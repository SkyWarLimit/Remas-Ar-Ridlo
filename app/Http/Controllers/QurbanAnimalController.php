<?php

namespace App\Http\Controllers;

use App\Enums\PeriodType;
use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Enums\QurbanPaymentStatus;
use App\Enums\UserRole;
use App\Http\Requests\SaveQurbanAnimalRequest;
use App\Http\Requests\SaveQurbanParticipantRequest;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanParticipant;
use App\Services\QurbanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class QurbanAnimalController extends Controller
{
    public function __construct(
        private readonly QurbanService $qurbanService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', QurbanAnimal::class);

        $isAdmin = $request->user()->role === UserRole::SystemAdmin;
        $periods = Period::query()
            ->where('type', PeriodType::IdulAdha->value)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name', 'type', 'is_active']);

        $requestedPeriodId = $request->integer('period_id');
        $selectedPeriod = $requestedPeriodId > 0
            ? $periods->firstWhere('id', $requestedPeriodId)
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $animalType = $request->string('animal_type')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $trashed = $isAdmin ? $request->string('trashed')->trim()->toString() : '';

        $query = QurbanAnimal::query()
            ->withSum('participants', 'share_count')
            ->withCount('participants')
            ->when($selectedPeriod, fn ($q) => $q->where('period_id', $selectedPeriod->id))
            ->when(! $selectedPeriod, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($animalType !== '', fn ($q) => $q->where('animal_type', $animalType))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(animal_code) LIKE ?', [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(label, '')) LIKE ?", [$pattern]);
                });
            });

        if ($trashed === 'with') {
            $query->withTrashed();
        } elseif ($trashed === 'only') {
            $query->onlyTrashed();
        }

        $animals = $query
            ->orderBy('animal_type')
            ->orderBy('animal_code')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Qurban/Index', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'animals' => $animals,
            'summary' => $selectedPeriod
                ? $this->qurbanService->buildPeriodSummary($selectedPeriod->id)
                : null,
            'animalTypes' => array_map(
                fn (QurbanAnimalType $t): array => [
                    'value' => $t->value,
                    'label' => $t->label(),
                    'max_shares' => $t->defaultMaxShares(),
                ],
                QurbanAnimalType::cases()
            ),
            'animalStatuses' => array_map(
                fn (QurbanAnimalStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                QurbanAnimalStatus::cases()
            ),
            'filters' => [
                'period_id' => $selectedPeriod?->id,
                'animal_type' => $animalType,
                'status' => $status,
                'search' => $search,
                'trashed' => $trashed,
            ],
            'canCreate' => $request->user()->can('create', QurbanAnimal::class),
            'isAdmin' => $isAdmin,
        ]);
    }

    public function store(SaveQurbanAnimalRequest $request): RedirectResponse
    {
        Gate::authorize('create', QurbanAnimal::class);

        try {
            $animal = $this->qurbanService->createAnimal($request->validated(), $request->user());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('qurban.show', $animal)
            ->with('success', "Hewan Qurban {$animal->animal_code} berhasil ditambahkan. Silakan isi daftar shohibul qurban.");
    }

    public function show(Request $request, QurbanAnimal $qurbanAnimal): Response
    {
        Gate::authorize('view', $qurbanAnimal);

        $qurbanAnimal->load([
            'period:id,name,type,is_active',
            'creator:id,name',
            'participants.creator:id,name',
        ]);

        $sharesUsed = (int) $qurbanAnimal->participants->sum('share_count');

        return Inertia::render('Qurban/Show', [
            'animal' => $qurbanAnimal,
            'sharesUsed' => $sharesUsed,
            'sharesRemaining' => max(0, $qurbanAnimal->max_shares - $sharesUsed),
            'animalTypes' => array_map(
                fn (QurbanAnimalType $t): array => [
                    'value' => $t->value,
                    'label' => $t->label(),
                    'max_shares' => $t->defaultMaxShares(),
                ],
                QurbanAnimalType::cases()
            ),
            'animalStatuses' => array_map(
                fn (QurbanAnimalStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                QurbanAnimalStatus::cases()
            ),
            'paymentStatuses' => array_map(
                fn (QurbanPaymentStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                QurbanPaymentStatus::cases()
            ),
            'canUpdate' => $request->user()->can('update', $qurbanAnimal),
            'canDelete' => $request->user()->can('delete', $qurbanAnimal),
            'canManageParticipants' => $request->user()->can('manageParticipants', $qurbanAnimal),
        ]);
    }

    public function update(SaveQurbanAnimalRequest $request, QurbanAnimal $qurbanAnimal): RedirectResponse
    {
        Gate::authorize('update', $qurbanAnimal);

        try {
            $this->qurbanService->updateAnimal($qurbanAnimal, $request->validated(), $request->user());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return back()->with('success', "Data hewan {$qurbanAnimal->animal_code} berhasil diperbarui.");
    }

    public function destroy(Request $request, QurbanAnimal $qurbanAnimal): RedirectResponse
    {
        Gate::authorize('delete', $qurbanAnimal);

        $code = $qurbanAnimal->animal_code;
        $periodId = $qurbanAnimal->period_id;

        $this->qurbanService->deleteAnimal($qurbanAnimal, $request->user());

        return redirect()
            ->route('qurban.index', ['period_id' => $periodId])
            ->with('success', "Hewan Qurban {$code} berhasil diarsipkan.");
    }

    public function restore(Request $request, QurbanAnimal $qurbanAnimal): RedirectResponse
    {
        Gate::authorize('restore', $qurbanAnimal);

        $this->qurbanService->restoreAnimal($qurbanAnimal, $request->user());

        return back()->with('success', "Hewan Qurban {$qurbanAnimal->animal_code} berhasil dipulihkan.");
    }

    public function storeParticipant(SaveQurbanParticipantRequest $request, QurbanAnimal $qurbanAnimal): RedirectResponse
    {
        Gate::authorize('manageParticipants', $qurbanAnimal);

        try {
            $this->qurbanService->addParticipant($qurbanAnimal, $request->validated(), $request->user());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['participant' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Shohibul qurban berhasil ditambahkan.');
    }

    public function updateParticipant(
        SaveQurbanParticipantRequest $request,
        QurbanAnimal $qurbanAnimal,
        QurbanParticipant $qurbanParticipant
    ): RedirectResponse {
        if ($qurbanParticipant->qurban_animal_id !== $qurbanAnimal->id) {
            abort(404);
        }

        Gate::authorize('manageParticipants', $qurbanAnimal);

        try {
            $this->qurbanService->updateParticipant($qurbanAnimal, $qurbanParticipant, $request->validated(), $request->user());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['participant' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Data shohibul qurban berhasil diperbarui.');
    }

    public function destroyParticipant(
        Request $request,
        QurbanAnimal $qurbanAnimal,
        QurbanParticipant $qurbanParticipant
    ): RedirectResponse {
        if ($qurbanParticipant->qurban_animal_id !== $qurbanAnimal->id) {
            abort(404);
        }

        Gate::authorize('manageParticipants', $qurbanAnimal);

        $this->qurbanService->deleteParticipant($qurbanAnimal, $qurbanParticipant, $request->user());

        return back()->with('success', 'Shohibul qurban berhasil dihapus dari hewan ini.');
    }
}