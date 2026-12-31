<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Period;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\QurbanService;
use App\Services\TakjilService;
use App\Services\ZakatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AppSettingController extends Controller
{
    public const ABOUT_CACHE_KEY = 'public.about_page';

    public const MOSQUE_ABOUT_CACHE_KEY = 'public.mosque_about_page';

    public const ARCHIVE_ACCESS_CACHE_KEY = 'settings.archive_access';

    public const HOME_HERO_CACHE_KEY = 'public.home_hero';

    public function __construct(
        private readonly ActivityLogService $activityLog,
        private readonly ZakatService $zakatService,
        private readonly TakjilService $takjilService,
        private readonly QurbanService $qurbanService
    ) {}

    public static function canUserAccessArchive(?User $user): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $access = Cache::rememberForever(self::ARCHIVE_ACCESS_CACHE_KEY, function (): array {
            $value = AppSetting::query()->where('key', 'archive_access')->value('value');

            return [
                'allow_operator' => (bool) data_get($value, 'allow_operator', false),
                'allow_pengawas' => (bool) data_get($value, 'allow_pengawas', false),
            ];
        });

        if ($user->isOperator()) {
            return (bool) ($access['allow_operator'] ?? false);
        }

        if ($user->isPengawas()) {
            return (bool) ($access['allow_pengawas'] ?? false);
        }

        return false;
    }

    public static function formatOfficersWithUrls(mixed $officers): array
    {
        if (! is_array($officers)) {
            return [];
        }

        return collect($officers)
            ->map(function ($item): array {
                $photoPath = is_string($item['photo_path'] ?? null) && trim($item['photo_path']) !== ''
                    ? trim($item['photo_path'])
                    : null;

                return [
                    'role' => trim((string) ($item['role'] ?? '')),
                    'name' => trim((string) ($item['name'] ?? '')),
                    'photo_path' => $photoPath,
                    'photo_url' => ($photoPath && Storage::disk('public')->exists($photoPath))
                        ? Storage::disk('public')->url($photoPath)
                        : null,
                ];
            })
            ->values()
            ->all();
    }

    public function index(): Response
    {
        Gate::authorize('viewAny', AppSetting::class);

        AppSetting::query()->firstOrCreate(
            ['key' => 'payment_qris'],
            [
                'value' => [
                    'qris_image_path' => null,
                    'qris_label' => null,
                    'bank_account_info' => null,
                ],
                'description' => 'Foto QRIS statis dan informasi rekening cadangan untuk zakat/donasi mandiri.',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'qurban_payment_qris'],
            [
                'value' => [
                    'qris_image_path' => null,
                    'qris_label' => null,
                    'bank_account_info' => null,
                    'min_dp_per_share' => 500000,
                    'min_dp_per_whole_goat' => 300000,
                    'allow_on_site_payment' => true,
                ],
                'description' => 'Foto QRIS khusus Qurban, rekening cadangan, batas minimal DP, dan opsi bayar di tempat.',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'about_page'],
            [
                'value' => [
                    'headline' => null,
                    'history' => null,
                    'vision' => null,
                    'mission' => null,
                    'officers' => [],
                    'maps_url' => null,
                    'social_instagram' => null,
                    'email' => null,
                ],
                'description' => 'Konten halaman publik Tentang Remas (/tentang): sejarah, visi, misi, pengurus Remas, foto, dan kontak.',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'mosque_about_page'],
            [
                'value' => [
                    'headline' => null,
                    'history' => null,
                    'vision' => null,
                    'mission' => null,
                    'officers' => [],
                    'maps_url' => null,
                    'social_instagram' => null,
                    'email' => null,
                ],
                'description' => 'Konten halaman publik Tentang Masjid (/tentang): sejarah, visi, misi, pengurus Takmir, foto, dan kontak.',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'home_hero'],
            [
                'value' => [
                    'greeting_title' => null,
                    'greeting_description' => null,
                    'ramadan_title' => null,
                    'ramadan_description' => null,
                    'qurban_title' => null,
                    'qurban_description' => null,
                    'agenda_title' => null,
                    'agenda_description' => null,
                ],
                'description' => 'Judul dan deskripsi slideshow sapaan & layanan pada banner utama Beranda (/). Kosongkan field jika ingin memakai teks bawaan.',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'qurban_access'],
            [
                'value' => [
                    'allow_operator' => false,
                    'allow_pengawas' => false,
                ],
                'description' => 'Hak akses modul Qurban untuk role Operator dan Pengawas (bawaannya khusus System Admin).',
            ]
        );

        AppSetting::query()->firstOrCreate(
            ['key' => 'archive_access'],
            [
                'value' => [
                    'allow_operator' => false,
                    'allow_pengawas' => false,
                ],
                'description' => 'Hak akses arsip periode non-aktif di menu Laporan untuk role Operator dan Pengawas (bawaannya khusus System Admin).',
            ]
        );

        $settings = AppSetting::query()
            ->with('updater:id,name')
            ->orderBy('key')
            ->get();

        // Sisipkan photo_url untuk masing-masing pengurus Remas & Masjid
        $settings->transform(function (AppSetting $setting): AppSetting {
            if (in_array($setting->key, ['about_page', 'mosque_about_page'], true)) {
                $value = is_array($setting->value) ? $setting->value : [];
                $value['officers'] = self::formatOfficersWithUrls($value['officers'] ?? []);
                $setting->value = $value;
            }

            return $setting;
        });

        $qrisSetting = $settings->firstWhere('key', 'payment_qris');
        $qrisPath = data_get($qrisSetting?->value, 'qris_image_path');

        $qurbanQrisSetting = $settings->firstWhere('key', 'qurban_payment_qris');
        $qurbanQrisPath = data_get($qurbanQrisSetting?->value, 'qris_image_path');

        return Inertia::render('Admin/AppSettings', [
            'settings' => $settings,
            'qrisImageUrl' => (is_string($qrisPath) && $qrisPath !== '' && Storage::disk('public')->exists($qrisPath))
                ? Storage::disk('public')->url($qrisPath)
                : null,
            'qurbanQrisImageUrl' => (is_string($qurbanQrisPath) && $qurbanQrisPath !== '' && Storage::disk('public')->exists($qurbanQrisPath))
                ? Storage::disk('public')->url($qurbanQrisPath)
                : null,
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
                'value.show_muzakki_list' => ['sometimes', 'boolean'],
                'value.show_qurban_list' => ['sometimes', 'boolean'],
            ],
            'self_service' => [
                'value' => ['required', 'array'],
                'value.zakat_enabled' => ['required', 'boolean'],
                'value.takjil_enabled' => ['required', 'boolean'],
                'value.zakat_rice_enabled' => ['sometimes', 'boolean'],
                'value.qurban_enabled' => ['sometimes', 'boolean'],
            ],
            'payment_qris' => [
                'value' => ['required', 'array'],
                'value.qris_label' => ['nullable', 'string', 'max:120'],
                'value.bank_account_info' => ['nullable', 'string', 'max:500'],
            ],
            'qurban_payment_qris' => [
                'value' => ['required', 'array'],
                'value.qris_label' => ['nullable', 'string', 'max:120'],
                'value.bank_account_info' => ['nullable', 'string', 'max:500'],
                'value.min_dp_per_share' => ['nullable', 'integer', 'min:0', 'max:50000000'],
                'value.min_dp_per_whole_goat' => ['nullable', 'integer', 'min:0', 'max:50000000'],
                'value.allow_on_site_payment' => ['sometimes', 'boolean'],
            ],
            'about_page', 'mosque_about_page' => [
                'value' => ['required', 'array'],
                'value.headline' => ['nullable', 'string', 'max:160'],
                'value.history' => ['nullable', 'string', 'max:4000'],
                'value.vision' => ['nullable', 'string', 'max:1000'],
                'value.mission' => ['nullable', 'string', 'max:2500'],
                'value.officers' => ['nullable', 'array', 'max:20'],
                'value.officers.*.role' => ['required_with:value.officers', 'string', 'max:80'],
                'value.officers.*.name' => ['required_with:value.officers', 'string', 'max:120'],
                'value.officers.*.photo_path' => ['nullable', 'string', 'max:255'],
                'value.maps_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
                'value.social_instagram' => ['nullable', 'string', 'max:120'],
                'value.email' => ['nullable', 'email', 'max:120'],
            ],
            'home_hero' => [
                'value' => ['required', 'array'],
                'value.greeting_title' => ['nullable', 'string', 'max:140'],
                'value.greeting_description' => ['nullable', 'string', 'max:400'],
                'value.ramadan_title' => ['nullable', 'string', 'max:140'],
                'value.ramadan_description' => ['nullable', 'string', 'max:400'],
                'value.qurban_title' => ['nullable', 'string', 'max:140'],
                'value.qurban_description' => ['nullable', 'string', 'max:400'],
                'value.agenda_title' => ['nullable', 'string', 'max:140'],
                'value.agenda_description' => ['nullable', 'string', 'max:400'],
            ],
            'qurban_access', 'archive_access' => [
                'value' => ['required', 'array'],
                'value.allow_operator' => ['required', 'boolean'],
                'value.allow_pengawas' => ['required', 'boolean'],
            ],
            default => [
                'value' => ['required', 'array'],
            ],
        };

        $validated = $request->validate($rules, [
            'value.template.regex' => 'Template nomor surat wajib menyertakan penanda {seq}.',
            'value.maps_url.url' => 'Link Google Maps harus berupa URL http:// atau https:// yang valid.',
            'value.email.email' => 'Format email kontak tidak valid.',
            'value.officers.*.role.required_with' => 'Jabatan pengurus wajib diisi.',
            'value.officers.*.name.required_with' => 'Nama pengurus wajib diisi.',
            'value.greeting_title.max' => 'Judul slide salam maksimal 140 karakter.',
            'value.greeting_description.max' => 'Deskripsi slide salam maksimal 400 karakter.',
            'value.ramadan_title.max' => 'Judul slide Ramadan maksimal 140 karakter.',
            'value.ramadan_description.max' => 'Deskripsi slide Ramadan maksimal 400 karakter.',
            'value.qurban_title.max' => 'Judul slide Idul Adha maksimal 140 karakter.',
            'value.qurban_description.max' => 'Deskripsi slide Idul Adha maksimal 400 karakter.',
            'value.agenda_title.max' => 'Judul slide kegiatan maksimal 140 karakter.',
            'value.agenda_description.max' => 'Deskripsi slide kegiatan maksimal 400 karakter.',
        ]);

        $current = is_array($appSetting->value) ? $appSetting->value : [];
        $newValue = $validated['value'];
        $removedPhotoPaths = [];

        if ($appSetting->key === 'org_profile') {
            $newValue['logo_path'] = $current['logo_path'] ?? null;
            $newValue['mosque_logo_path'] = $current['mosque_logo_path'] ?? null;
        } elseif ($appSetting->key === 'public_board') {
            $newValue['show_muzakki_list'] = array_key_exists('show_muzakki_list', $newValue)
                ? (bool) $newValue['show_muzakki_list']
                : (bool) ($current['show_muzakki_list'] ?? true);
            $newValue['show_qurban_list'] = array_key_exists('show_qurban_list', $newValue)
                ? (bool) $newValue['show_qurban_list']
                : (bool) ($current['show_qurban_list'] ?? true);
        } elseif ($appSetting->key === 'self_service') {
            $newValue['zakat_rice_enabled'] = array_key_exists('zakat_rice_enabled', $newValue)
                ? (bool) $newValue['zakat_rice_enabled']
                : (bool) ($current['zakat_rice_enabled'] ?? true);
            $newValue['qurban_enabled'] = array_key_exists('qurban_enabled', $newValue)
                ? (bool) $newValue['qurban_enabled']
                : (bool) ($current['qurban_enabled'] ?? true);
        } elseif ($appSetting->key === 'payment_qris') {
            $newValue['qris_image_path'] = $current['qris_image_path'] ?? null;
        } elseif ($appSetting->key === 'qurban_payment_qris') {
            $newValue = [
                'qris_image_path' => $current['qris_image_path'] ?? null,
                'qris_label' => is_string($newValue['qris_label'] ?? null) && trim($newValue['qris_label']) !== ''
                    ? trim($newValue['qris_label'])
                    : null,
                'bank_account_info' => is_string($newValue['bank_account_info'] ?? null) && trim($newValue['bank_account_info']) !== ''
                    ? trim($newValue['bank_account_info'])
                    : null,
                'min_dp_per_share' => isset($newValue['min_dp_per_share']) && $newValue['min_dp_per_share'] !== ''
                    ? max(0, (int) $newValue['min_dp_per_share'])
                    : (int) ($current['min_dp_per_share'] ?? 0),
                'min_dp_per_whole_goat' => isset($newValue['min_dp_per_whole_goat']) && $newValue['min_dp_per_whole_goat'] !== ''
                    ? max(0, (int) $newValue['min_dp_per_whole_goat'])
                    : (int) ($current['min_dp_per_whole_goat'] ?? 0),
                'allow_on_site_payment' => array_key_exists('allow_on_site_payment', $newValue)
                    ? (bool) $newValue['allow_on_site_payment']
                    : (bool) ($current['allow_on_site_payment'] ?? true),
            ];
        } elseif (in_array($appSetting->key, ['qurban_access', 'archive_access'], true)) {
            $newValue = [
                'allow_operator' => (bool) ($newValue['allow_operator'] ?? false),
                'allow_pengawas' => (bool) ($newValue['allow_pengawas'] ?? false),
            ];
        } elseif ($appSetting->key === 'home_hero') {
            $trimOrNull = fn (mixed $v): ?string => (is_string($v) && trim($v) !== '') ? trim($v) : null;

            $newValue = [
                'greeting_title' => $trimOrNull($newValue['greeting_title'] ?? null),
                'greeting_description' => $trimOrNull($newValue['greeting_description'] ?? null),
                'ramadan_title' => $trimOrNull($newValue['ramadan_title'] ?? null),
                'ramadan_description' => $trimOrNull($newValue['ramadan_description'] ?? null),
                'qurban_title' => $trimOrNull($newValue['qurban_title'] ?? null),
                'qurban_description' => $trimOrNull($newValue['qurban_description'] ?? null),
                'agenda_title' => $trimOrNull($newValue['agenda_title'] ?? null),
                'agenda_description' => $trimOrNull($newValue['agenda_description'] ?? null),
            ];
        } elseif (in_array($appSetting->key, ['about_page', 'mosque_about_page'], true)) {
            $trimOrNull = fn (mixed $v): ?string => (is_string($v) && trim($v) !== '') ? trim($v) : null;

            $existingPhotoPaths = collect($current['officers'] ?? [])
                ->pluck('photo_path')
                ->filter(fn ($p): bool => is_string($p) && trim($p) !== '')
                ->values()
                ->all();

            $officers = collect($newValue['officers'] ?? [])
                ->map(function ($item) use ($existingPhotoPaths): array {
                    $photoPath = is_string($item['photo_path'] ?? null) ? trim($item['photo_path']) : '';
                    // Hanya izinkan photo_path yang memang sudah tersimpan di setting ini
                    $safePhotoPath = ($photoPath !== '' && in_array($photoPath, $existingPhotoPaths, true))
                        ? $photoPath
                        : null;

                    return [
                        'role' => trim((string) ($item['role'] ?? '')),
                        'name' => trim((string) ($item['name'] ?? '')),
                        'photo_path' => $safePhotoPath,
                    ];
                })
                ->filter(fn (array $item): bool => $item['role'] !== '' && $item['name'] !== '')
                ->values()
                ->all();

            $keptPhotoPaths = collect($officers)
                ->pluck('photo_path')
                ->filter()
                ->all();

            // Simpan daftar foto pengurus yang dihapus; eksekusi delete setelah transaksi DB berhasil
            $removedPhotoPaths = array_diff($existingPhotoPaths, $keptPhotoPaths);

            $newValue = [
                'headline' => $trimOrNull($newValue['headline'] ?? null),
                'history' => $trimOrNull($newValue['history'] ?? null),
                'vision' => $trimOrNull($newValue['vision'] ?? null),
                'mission' => $trimOrNull($newValue['mission'] ?? null),
                'officers' => $officers,
                'maps_url' => $trimOrNull($newValue['maps_url'] ?? null),
                'social_instagram' => $trimOrNull($newValue['social_instagram'] ?? null),
                'email' => $trimOrNull($newValue['email'] ?? null),
            ];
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

        // Hapus file foto pengurus lama hanya setelah transaksi DB sukses
        foreach ($removedPhotoPaths as $removedPath) {
            if (Storage::disk('public')->exists($removedPath)) {
                Storage::disk('public')->delete($removedPath);
            }
        }

        if ($appSetting->key === 'org_profile') {
            AppSetting::forgetBrandingCache();
        }

        if ($appSetting->key === 'about_page') {
            Cache::forget(self::ABOUT_CACHE_KEY);
        }

        if ($appSetting->key === 'mosque_about_page') {
            Cache::forget(self::MOSQUE_ABOUT_CACHE_KEY);
        }

        if ($appSetting->key === 'home_hero') {
            Cache::forget(self::HOME_HERO_CACHE_KEY);
        }

        if ($appSetting->key === 'qurban_access') {
            $this->qurbanService->forgetAccessCache();
        }

        if ($appSetting->key === 'archive_access') {
            Cache::forget(self::ARCHIVE_ACCESS_CACHE_KEY);
        }

        if ($appSetting->key === 'public_board') {
            Period::query()->pluck('id')->each(function (int $periodId): void {
                $this->zakatService->forgetPublicBoardCache($periodId);
                $this->takjilService->forgetCalendarCache($periodId);
                $this->qurbanService->forgetPublicBoardCache($periodId);
            });
        }

        return back()->with('success', "Pengaturan '{$appSetting->key}' berhasil disimpan.");
    }

    public function uploadOfficerPhoto(Request $request, AppSetting $appSetting, int $index): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if (! in_array($appSetting->key, ['about_page', 'mosque_about_page'], true)) {
            abort(404);
        }

        $value = is_array($appSetting->value) ? $appSetting->value : [];
        $officers = is_array($value['officers'] ?? null) ? array_values($value['officers']) : [];

        if (! array_key_exists($index, $officers)) {
            return back()->withErrors([
                'photo' => 'Baris pengurus tidak ditemukan. Simpan daftar pengurus terlebih dahulu sebelum mengunggah foto.',
            ]);
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'photo.required' => 'Pilih file foto pengurus terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus PNG, JPG, JPEG, atau WebP (SVG tidak diizinkan demi keamanan).',
            'photo.max' => 'Ukuran maksimal foto pengurus adalah 2 MB.',
        ]);

        $folder = $appSetting->key === 'mosque_about_page' ? 'officers/mosque' : 'officers/remas';
        $oldValues = ['value' => $appSetting->value];
        $oldPath = $officers[$index]['photo_path'] ?? null;
        $newPath = $request->file('photo')->store($folder, 'public');

        try {
            DB::transaction(function () use ($appSetting, $value, $officers, $index, $newPath, $oldValues, $request): void {
                $officers[$index]['photo_path'] = $newPath;
                $value['officers'] = $officers;

                $appSetting->update([
                    'value' => $value,
                    'updated_by' => $request->user()->id,
                ]);

                $this->activityLog->log(
                    'setting.officer_photo_uploaded',
                    $appSetting,
                    $oldValues,
                    ['key' => $appSetting->key, 'index' => $index, 'photo_path' => $newPath],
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

        Cache::forget($appSetting->key === 'mosque_about_page' ? self::MOSQUE_ABOUT_CACHE_KEY : self::ABOUT_CACHE_KEY);

        $label = $appSetting->key === 'mosque_about_page' ? 'pengurus Masjid' : 'pengurus Remas';

        return back()->with('success', "Foto {$label} berhasil diperbarui.");
    }

    public function deleteOfficerPhoto(Request $request, AppSetting $appSetting, int $index): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if (! in_array($appSetting->key, ['about_page', 'mosque_about_page'], true)) {
            abort(404);
        }

        $value = is_array($appSetting->value) ? $appSetting->value : [];
        $officers = is_array($value['officers'] ?? null) ? array_values($value['officers']) : [];

        if (! array_key_exists($index, $officers)) {
            abort(404);
        }

        $oldValues = ['value' => $appSetting->value];
        $oldPath = $officers[$index]['photo_path'] ?? null;

        DB::transaction(function () use ($appSetting, $value, $officers, $index, $oldValues, $request): void {
            $officers[$index]['photo_path'] = null;
            $value['officers'] = $officers;

            $appSetting->update([
                'value' => $value,
                'updated_by' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'setting.officer_photo_deleted',
                $appSetting,
                $oldValues,
                ['key' => $appSetting->key, 'index' => $index],
                $request->user()
            );
        });

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        Cache::forget($appSetting->key === 'mosque_about_page' ? self::MOSQUE_ABOUT_CACHE_KEY : self::ABOUT_CACHE_KEY);

        $label = $appSetting->key === 'mosque_about_page' ? 'pengurus Masjid' : 'pengurus Remas';

        return back()->with('success', "Foto {$label} berhasil dihapus.");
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

    public function uploadQris(Request $request, AppSetting $appSetting): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if (! in_array($appSetting->key, ['payment_qris', 'qurban_payment_qris'], true)) {
            abort(404);
        }

        $request->validate([
            'qris' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'qris.required' => 'Pilih file gambar QRIS terlebih dahulu.',
            'qris.image' => 'File harus berupa gambar yang valid.',
            'qris.mimes' => 'Format QRIS harus PNG, JPG, JPEG, atau WebP (SVG tidak diizinkan demi keamanan).',
            'qris.max' => 'Ukuran maksimal foto QRIS adalah 2 MB.',
        ]);

        $folder = $appSetting->key === 'qurban_payment_qris' ? 'qurban-payment-qris' : 'payment-qris';
        $oldValues = ['value' => $appSetting->value];
        $oldPath = data_get($appSetting->value, 'qris_image_path');
        $newPath = $request->file('qris')->store($folder, 'public');

        try {
            DB::transaction(function () use ($appSetting, $newPath, $oldValues, $request): void {
                $value = is_array($appSetting->value) ? $appSetting->value : [];
                $value['qris_image_path'] = $newPath;

                $appSetting->update([
                    'value' => $value,
                    'updated_by' => $request->user()->id,
                ]);

                $this->activityLog->log(
                    'setting.qris_uploaded',
                    $appSetting,
                    $oldValues,
                    ['key' => $appSetting->key, 'qris_image_path' => $newPath],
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

        $label = $appSetting->key === 'qurban_payment_qris' ? 'Foto QRIS Qurban' : 'Foto QRIS';

        return back()->with('success', "{$label} berhasil diperbarui.");
    }

    public function deleteQris(Request $request, AppSetting $appSetting): RedirectResponse
    {
        Gate::authorize('update', $appSetting);

        if (! in_array($appSetting->key, ['payment_qris', 'qurban_payment_qris'], true)) {
            abort(404);
        }

        $oldValues = ['value' => $appSetting->value];
        $oldPath = data_get($appSetting->value, 'qris_image_path');

        DB::transaction(function () use ($appSetting, $oldValues, $request): void {
            $value = is_array($appSetting->value) ? $appSetting->value : [];
            $value['qris_image_path'] = null;

            $appSetting->update([
                'value' => $value,
                'updated_by' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'setting.qris_deleted',
                $appSetting,
                $oldValues,
                ['key' => $appSetting->key, 'qris_image_path' => null],
                $request->user()
            );
        });

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $label = $appSetting->key === 'qurban_payment_qris' ? 'Foto QRIS Qurban' : 'Foto QRIS';

        return back()->with('success', "{$label} berhasil dihapus.");
    }
}