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
            'canManage' => $request->user()->can('create', Period::class),
        ]);
    }

    public function store(SavePeriodRequest $request): RedirectResponse
    {
        Gate::authorize('create', Period::class);

        $validated = $request->validated();
        $isActive = (bool) ($validated['is_active'] ?? false);

        DB::transaction(function () use ($validated, $isActive, $request): void {
            if ($isActive) {
                Period::query()->where('is_active', true)->update(['is_active' => false]);
            }

            $period = Period::create([
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $isActive,
                'settings' => $validated['settings'] ?? null,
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
        });

        return back()->with('success', 'Periode baru berhasil ditambahkan.');
    }

    public function update(SavePeriodRequest $request, Period $period): RedirectResponse
    {
        Gate::authorize('update', $period);

        $validated = $request->validated();
        $isActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : $period->is_active;

        DB::transaction(function () use ($period, $validated, $isActive, $request): void {
            $oldValues = [
                'name' => $period->name,
                'type' => $period->type->value,
                'start_date' => $period->start_date?->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
                'is_active' => $period->is_active,
                'settings' => $period->settings,
            ];

            if ($isActive) {
                Period::query()->whereKeyNot($period->id)->update(['is_active' => false]);
            }

            $period->update([
                'name' => trim($validated['name']),
                'type' => $validated['type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $isActive,
                'settings' => $validated['settings'] ?? $period->settings,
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

        $this->zakatService->forgetPublicBoardCache($period->id);
        $this->takjilService->forgetCalendarCache($period->id);
        $this->qurbanService->forgetPublicBoardCache($period->id);

        return back()->with('success', 'Data periode & nominal standar berhasil diperbarui.');
    }

    public function activate(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('update', $period);

        DB::transaction(function () use ($period, $request): void {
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

        $this->zakatService->forgetPublicBoardCache($period->id);
        $this->takjilService->forgetCalendarCache($period->id);
        $this->qurbanService->forgetPublicBoardCache($period->id);

        return back()->with('success', "Periode {$period->name} kini aktif.");
    }

    public function destroy(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('delete', $period);

        if ($period->is_active) {
            return back()->with('error', 'Periode yang sedang aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.');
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

        $this->zakatService->forgetPublicBoardCache($period->id);
        $this->takjilService->forgetCalendarCache($period->id);
        $this->qurbanService->forgetPublicBoardCache($period->id);

        return back()->with('success', "Periode {$period->name} berhasil dihapus.");
    }
}