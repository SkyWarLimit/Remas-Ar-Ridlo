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
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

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

        DB::transaction(function () use ($appSetting, $validated, $request): void {
            $oldValues = ['value' => $appSetting->value];

            $appSetting->update([
                'value' => $validated['value'],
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

        if ($appSetting->key === 'public_board') {
            Period::query()->pluck('id')->each(function (int $periodId): void {
                $this->zakatService->forgetPublicBoardCache($periodId);
                $this->takjilService->forgetCalendarCache($periodId);
            });
        }

        return back()->with('success', "Pengaturan '{$appSetting->key}' berhasil disimpan.");
    }
}