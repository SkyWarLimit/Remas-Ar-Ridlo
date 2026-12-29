<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Period;
use App\Services\ActivityLogService;
use App\Services\TakjilService;
use App\Services\ZakatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AppSettingController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
        private readonly ZakatService $zakatService,
        private readonly TakjilService $takjilService
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', AppSetting::class);

        return Inertia::render('Admin/AppSettings', [
            'settings' => AppSetting::query()
                ->with('updater:id,name')
                ->orderBy('key')
                ->get(),
        ]);
    }

    public function update(Request $request, AppSetting $appSetting): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        $rules = match ($appSetting->key) {
            'org_profile' => [
                'value' => ['required', 'array'],
                'value.organization_name' => ['required', 'string', 'max:120'],
                'value.mosque_name' => ['required', 'string', 'max:120'],
                'value.address' => ['nullable', 'string', 'max:300'],
                'value.whatsapp_committee' => ['nullable', 'string', 'max:30'],
            ],
            'letter_format' => [
                'value' => ['required', 'array'],
                'value.template' => ['required', 'string', 'max:120', 'regex:/\{seq\}/'],
                'value.reset_scope' => ['required', Rule::in(['year', 'year_type'])],
            ],
            'public_board' => [
                'value' => ['required', 'array'],
                'value.enabled' => ['required', 'boolean'],
                'value.cache_ttl_seconds' => ['required', 'integer', 'between:5,300'],
            ],
            'self_service' => [
                'value' => ['required', 'array'],
                'value.zakat_enabled' => ['required', 'boolean'],
                'value.takjil_enabled' => ['required', 'boolean'],
            ],
            default => [
                'value' => ['required', 'array'],
            ],
        };

        $validated = $request->validate($rules, [
            'value.template.regex' => 'Template nomor surat wajib menyertakan penanda {seq}.',
        ]);

        $newValue = $validated['value'];

        if ($appSetting->key === 'org_profile') {
            $current = is_array($appSetting->value) ? $appSetting->value : [];
            $newValue['logo_path'] = $current['logo_path'] ?? null;
            $newValue['mosque_logo_path'] = $current['mosque_logo_path'] ?? null;
        }

        DB::transaction(function () use ($appSetting, $newValue, $request): void {
            $oldValues = ['value' => $appSetting->value];

            $appSetting->update([
                'value' => $newValue,
                'updated_by' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'setting.updated',
                $appSetting,
                $oldValues,
                ['key' => $appSetting->key, 'value' => $appSetting->value],
                $request->user()
            );
        });

        if ($appSetting->key === 'org_profile') {
            AppSetting::forgetBrandingCache();
        }

        if ($appSetting->key === 'public_board') {
            Period::query()->pluck('id')->each(function (int $periodId): void {
                $this->zakatService->forgetPublicBoardCache($periodId);
                $this->takjilService->forgetCalendarCache($periodId);
            });
        }

        return back()->with('success', "Pengaturan '{$appSetting->key}' berhasil disimpan.");
    }

    public function uploadLogo(Request $request, AppSetting $appSetting): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if ($appSetting->key !== 'org_profile') {
            abort(404);
        }

        $validated = $request->validate([
            'slot' => ['required', Rule::in(['remas', 'mosque'])],
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'logo.required' => 'Pilih file gambar logo terlebih dahulu.',
            'logo.image' => 'File harus berupa gambar yang valid.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WebP (SVG tidak diizinkan demi keamanan).',
            'logo.max' => 'Ukuran maksimal logo adalah 2 MB.',
        ]);

        $field = $validated['slot'] === 'mosque' ? 'mosque_logo_path' : 'logo_path';
        $oldValues = ['value' => $appSetting->value];
        $oldPath = data_get($appSetting->value, $field);
        $newPath = $request->file('logo')->store('branding', 'public');

        try {
            DB::transaction(function () use ($appSetting, $field, $newPath, $oldValues, $validated, $request): void {
                $value = is_array($appSetting->value) ? $appSetting->value : [];
                $value[$field] = $newPath;

                $appSetting->update([
                    'value' => $value,
                    'updated_by' => $request->user()->id,
                ]);

                $this->activityLog->log(
                    'setting.logo_uploaded',
                    $appSetting,
                    $oldValues,
                    ['key' => $appSetting->key, 'slot' => $validated['slot'], $field => $newPath],
                    $request->user()
                );
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        AppSetting::forgetBrandingCache();

        $label = $validated['slot'] === 'mosque' ? 'Logo masjid' : 'Logo Remas';

        return back()->with('success', "{$label} berhasil diperbarui.");
    }

    public function deleteLogo(Request $request, AppSetting $appSetting, string $slot): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if ($appSetting->key !== 'org_profile' || ! in_array($slot, ['remas', 'mosque'], true)) {
            abort(404);
        }

        $field = $slot === 'mosque' ? 'mosque_logo_path' : 'logo_path';
        $oldValues = ['value' => $appSetting->value];
        $oldPath = data_get($appSetting->value, $field);

        DB::transaction(function () use ($appSetting, $field, $oldValues, $slot, $request): void {
            $value = is_array($appSetting->value) ? $appSetting->value : [];
            $value[$field] = null;

            $appSetting->update([
                'value' => $value,
                'updated_by' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'setting.logo_deleted',
                $appSetting,
                $oldValues,
                ['key' => $appSetting->key, 'slot' => $slot],
                $request->user()
            );
        });

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        AppSetting::forgetBrandingCache();

        $label = $slot === 'mosque' ? 'Logo masjid' : 'Logo Remas';

        return back()->with('success', "{$label} dikembalikan ke tampilan default.");
    }
}