<?php

namespace App\Http\Controllers;

use App\Enums\PeriodType;
use App\Http\Requests\SavePeriodRequest;
use App\Models\Period;
use App\Services\ActivityLogService;
use App\Services\QurbanService;
use App\Services\TakjilService;
use App\Services\ZakatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
        private readonly ZakatService $zakatService,
        private readonly TakjilService $takjilService,
        private readonly QurbanService $qurbanService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Period::class);

        $periods = Period::query()
            ->withCount(['zakatTransactions', 'takjilDonations', 'qurbanAnimals', 'letters', 'events'])
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Periods/Index', [
            'periods' => $periods,
            'periodTypes' => array_map(
                fn (PeriodType $t): array => ['value' => $t->value, 'label' => $t->label()],
                PeriodType::cases()
            ),
            'autoSuggest' => [
                PeriodType::Ramadan->value => $this->buildAutoSuggest(PeriodType::Ramadan),
                PeriodType::IdulAdha->value => $this->buildAutoSuggest(PeriodType::IdulAdha),
            ],
            'canManage' => $request->user()->can('create', Period::class),
        ]);
    }

    public function store(SavePeriodRequest $request): RedirectResponse
    {
        Gate::authorize('create', Period::class);

        $validated = $request->validated();
        $isActive = (bool) ($validated['is_active'] ?? false);
        $settings = $this->normalizePeriodSettings($validated['type'], $validated['settings'] ?? null);
        $previousActiveIds = [];

        DB::transaction(function () use ($validated, $isActive, $settings, $request, &$previousActiveIds): void {
            if ($isActive) {
                $previousActiveIds = Period::query()->where('is_active', true)->pluck('id')->all();
                Period::query()->where('is_active', true)->update(['is_active' => false]);
            }

            $period = Period::create([
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $isActive,
                'settings' => $settings,
            ]);

            $this->activityLog->log(
                'period.created',
                $period,
                null,
                [
                    'name' => $period->name,
                    'type' => $period->type->value,
                    'is_active' => $period->is_active,
                    'settings' => $period->settings,
                ],
                $request->user()
            );

            $previousActiveIds[] = $period->id;
        });

        $this->forgetPeriodCaches(array_unique($previousActiveIds));

        return back()->with('success', 'Periode baru berhasil ditambahkan.');
    }

    public function update(SavePeriodRequest $request, Period $period): RedirectResponse
    {
        Gate::authorize('update', $period);

        $validated = $request->validated();
        $isActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : $period->is_active;

        $typeChanged = $period->type->value !== $validated['type'];
        $hasSettingsInput = array_key_exists('settings', $validated) && is_array($validated['settings']);
        $settings = ($hasSettingsInput || $typeChanged)
            ? $this->normalizePeriodSettings($validated['type'], $validated['settings'] ?? null)
            : $period->settings;

        $affectedPeriodIds = [$period->id];

        DB::transaction(function () use ($period, $validated, $isActive, $settings, $request, &$affectedPeriodIds): void {
            $oldValues = [
                'name' => $period->name,
                'type' => $period->type->value,
                'start_date' => $period->start_date?->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
                'is_active' => $period->is_active,
                'settings' => $period->settings,
            ];

            if ($isActive) {
                $otherActiveIds = Period::query()
                    ->whereKeyNot($period->id)
                    ->where('is_active', true)
                    ->pluck('id')
                    ->all();
                $affectedPeriodIds = array_merge($affectedPeriodIds, $otherActiveIds);
                Period::query()->whereKeyNot($period->id)->update(['is_active' => false]);
            }

            $period->update([
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $isActive,
                'settings' => $settings,
            ]);

            $this->activityLog->log(
                'period.updated',
                $period,
                $oldValues,
                [
                    'name' => $period->name,
                    'type' => $period->type->value,
                    'start_date' => $period->start_date?->toDateString(),
                    'end_date' => $period->end_date?->toDateString(),
                    'is_active' => $period->is_active,
                    'settings' => $period->settings,
                ],
                $request->user()
            );
        });

        $this->forgetPeriodCaches(array_unique($affectedPeriodIds));

        return back()->with('success', 'Data periode & nominal standar berhasil diperbarui.');
    }

    public function activate(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('update', $period);

        $affectedPeriodIds = [$period->id];

        DB::transaction(function () use ($period, $request, &$affectedPeriodIds): void {
            $otherActiveIds = Period::query()
                ->whereKeyNot($period->id)
                ->where('is_active', true)
                ->pluck('id')
                ->all();
            $affectedPeriodIds = array_merge($affectedPeriodIds, $otherActiveIds);

            Period::query()->whereKeyNot($period->id)->update(['is_active' => false]);
            $period->update(['is_active' => true]);

            $this->activityLog->log(
                'period.activated',
                $period,
                ['is_active' => false],
                ['is_active' => true],
                $request->user()
            );
        });

        $this->forgetPeriodCaches(array_unique($affectedPeriodIds));

        return back()->with('success', "Periode {$period->name} kini aktif.");
    }

    public function deactivate(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('update', $period);

        if (! $period->is_active) {
            return back()->with('error', "Periode {$period->name} memang sudah tidak aktif.");
        }

        DB::transaction(function () use ($period, $request): void {
            $period->update(['is_active' => false]);

            $this->activityLog->log(
                'period.deactivated',
                $period,
                ['is_active' => true],
                ['is_active' => false],
                $request->user()
            );
        });

        $this->forgetPeriodCaches([$period->id]);

        return back()->with('success', "Periode {$period->name} dinonaktifkan. Mode di luar periode (off-season) kini aktif.");
    }

    public function destroy(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('delete', $period);

        if ($period->is_active) {
            return back()->with('error', 'Periode yang sedang aktif tidak dapat dihapus. Nonaktifkan atau aktifkan periode lain terlebih dahulu.');
        }

        $period->loadCount(['zakatTransactions', 'takjilDonations', 'qurbanAnimals', 'letters', 'events']);

        $totalRelated = $period->zakat_transactions_count
            + $period->takjil_donations_count
            + $period->qurban_animals_count
            + $period->letters_count
            + $period->events_count;

        if ($totalRelated > 0) {
            return back()->with(
                'error',
                "Periode {$period->name} tidak dapat dihapus karena masih memiliki {$totalRelated} data terkait (zakat/takjil/qurban/surat/event)."
            );
        }

        DB::transaction(function () use ($period, $request): void {
            $oldValues = [
                'name' => $period->name,
                'type' => $period->type->value,
                'start_date' => $period->start_date?->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
            ];

            $this->activityLog->log(
                'period.deleted',
                $period,
                $oldValues,
                null,
                $request->user()
            );

            $period->delete();
        });

        $this->forgetPeriodCaches([$period->id]);

        return back()->with('success', "Periode {$period->name} berhasil dihapus.");
    }

    private function buildAutoSuggest(PeriodType $type): array
    {
        $latestSameType = Period::query()
            ->where('type', $type->value)
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();

        if ($latestSameType) {
            return [
                'source_period_name' => $latestSameType->name,
                'name' => $this->incrementPeriodYears($latestSameType->name, 1),
                'start_date' => $latestSameType->start_date?->copy()->addDays(354)->toDateString(),
                'end_date' => $latestSameType->end_date?->copy()->addDays(354)->toDateString(),
                'settings' => $this->normalizePeriodSettings($type->value, is_array($latestSameType->settings) ? $latestSameType->settings : null),
            ];
        }

        $latestAny = Period::query()
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();

        $hijriYear = null;
        $gregorianYear = null;

        if ($latestAny) {
            if (preg_match('/(?<!\d)(1[4-9]\d{2})(?!\d)/', $latestAny->name, $m) === 1) {
                $hijriYear = (int) $m[1];
            }
            if (preg_match('/(?<!\d)(20\d{2})(?!\d)/', $latestAny->name, $m) === 1) {
                $gregorianYear = (int) $m[1];
            }
        }

        $suggestedName = $type->label();
        if ($hijriYear !== null && $gregorianYear !== null) {
            $suggestedName .= " {$hijriYear} H / {$gregorianYear}";
        } elseif ($hijriYear !== null) {
            $suggestedName .= " {$hijriYear} H";
        } elseif ($gregorianYear !== null) {
            $suggestedName .= " {$gregorianYear}";
        } else {
            $suggestedName .= ' '.now()->year;
        }

        return [
            'source_period_name' => null,
            'name' => $suggestedName,
            'start_date' => null,
            'end_date' => null,
            'settings' => $this->normalizePeriodSettings($type->value, null),
        ];
    }

    private function incrementPeriodYears(string $name, int $yearStep = 1): string
    {
        if ($yearStep === 0) {
            return $name;
        }

        return (string) preg_replace_callback('/(?<!\d)(1[4-9]\d{2}|20\d{2})(?!\d)/', function (array $matches) use ($yearStep): string {
            return (string) ((int) $matches[1] + $yearStep);
        }, $name);
    }

    private function normalizePeriodSettings(string $type, ?array $settings): array
    {
        $source = is_array($settings) ? $settings : [];

        if ($type === PeriodType::IdulAdha->value) {
            $prices = is_array($source['qurban_prices'] ?? null) ? $source['qurban_prices'] : [];

            $customVariants = [];
            $usedKeys = ['sapi_hitam', 'sapi_coklat', 'kambing'];

            foreach (($source['qurban_custom_variants'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $animalKind = (string) ($item['animal_kind'] ?? 'sapi');
                if (! in_array($animalKind, ['sapi', 'kambing', 'domba'], true)) {
                    $animalKind = 'sapi';
                }

                $maxShares = $animalKind === 'sapi'
                    ? max(1, min(20, (int) ($item['max_shares'] ?? 7)))
                    : 1;
                $baseKey = trim((string) ($item['key'] ?? ''));
                $key = $baseKey !== '' ? Str::slug($baseKey, '_') : Str::slug($name, '_');
                if ($key === '') {
                    $key = 'varian';
                }

                $uniqueKey = $key;
                $suffix = 2;
                while (in_array($uniqueKey, $usedKeys, true)) {
                    $uniqueKey = "{$key}_{$suffix}";
                    $suffix++;
                }
                $usedKeys[] = $uniqueKey;

                $customVariants[] = [
                    'key' => $uniqueKey,
                    'name' => $name,
                    'animal_kind' => $animalKind,
                    'max_shares' => $maxShares,
                    'whole_price' => $this->toNullableInt($item['whole_price'] ?? null),
                    'share_price' => $maxShares > 1 ? $this->toNullableInt($item['share_price'] ?? null) : null,
                    'min_dp' => $this->toNullableInt($item['min_dp'] ?? null),
                ];
            }

            return [
                'qurban_prices' => [
                    'sapi_hitam' => [
                        'whole_price' => $this->toNullableInt(data_get($prices, 'sapi_hitam.whole_price')),
                        'share_price' => $this->toNullableInt(data_get($prices, 'sapi_hitam.share_price')),
                        'min_dp' => $this->toNullableInt(data_get($prices, 'sapi_hitam.min_dp')),
                    ],
                    'sapi_coklat' => [
                        'whole_price' => $this->toNullableInt(data_get($prices, 'sapi_coklat.whole_price')),
                        'share_price' => $this->toNullableInt(data_get($prices, 'sapi_coklat.share_price')),
                        'min_dp' => $this->toNullableInt(data_get($prices, 'sapi_coklat.min_dp')),
                    ],
                    'kambing' => [
                        'whole_price' => $this->toNullableInt(data_get($prices, 'kambing.whole_price')),
                        'min_dp' => $this->toNullableInt(data_get($prices, 'kambing.min_dp')),
                    ],
                ],
                'qurban_custom_variants' => $customVariants,
            ];
        }

        return [
            'beras_per_jiwa_kg' => $this->toNullableFloat($source['beras_per_jiwa_kg'] ?? null),
            'uang_per_jiwa' => $this->toNullableInt($source['uang_per_jiwa'] ?? null),
            'fidyah_per_hari' => $this->toNullableInt($source['fidyah_per_hari'] ?? null),
        ];
    }

    private function toNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function toNullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }

    private function forgetPeriodCaches(array $periodIds): void
    {
        foreach ($periodIds as $periodId) {
            $this->zakatService->forgetPublicBoardCache((int) $periodId);
            $this->takjilService->forgetCalendarCache((int) $periodId);
            $this->qurbanService->forgetPublicBoardCache((int) $periodId);
        }
    }
}