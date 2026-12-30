<?php

namespace App\Http\Controllers;

use App\Enums\PeriodType;
use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Enums\QurbanPaymentStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Requests\SaveQurbanAnimalRequest;
use App\Http\Requests\SaveQurbanParticipantRequest;
use App\Http\Requests\StoreQurbanSubmissionRequest;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanParticipant;
use App\Models\QurbanSubmission;
use App\Services\QurbanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            ->get(['id', 'name', 'type', 'is_active', 'settings']);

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
                        ->orWhereRaw("LOWER(COALESCE(label, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(variant_name, '')) LIKE ?", [$pattern]);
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

        $orgProfile = AppSetting::query()->where('key', 'org_profile')->value('value') ?? [];

        $pendingSubmissionsCount = $selectedPeriod
            ? QurbanSubmission::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', VerificationStatus::Pending->value)
                ->count()
            : 0;

        return Inertia::render('Qurban/Index', [
            'periods' => $periods->map(fn (Period $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'is_active' => $p->is_active,
            ])->values()->all(),
            'selectedPeriod' => $selectedPeriod ? [
                'id' => $selectedPeriod->id,
                'name' => $selectedPeriod->name,
                'type' => $selectedPeriod->type->value,
                'is_active' => $selectedPeriod->is_active,
            ] : null,
            'animals' => $animals,
            'summary' => $selectedPeriod
                ? $this->qurbanService->buildPeriodSummary($selectedPeriod->id)
                : null,
            'incompleteCows' => $selectedPeriod
                ? $this->qurbanService->getIncompleteCows($selectedPeriod->id, is_array($orgProfile) ? $orgProfile : [])
                : ['items' => [], 'count' => 0, 'total_remaining_slots' => 0, 'wa_offer_message' => ''],
            'pendingSubmissionsCount' => $pendingSubmissionsCount,
            'periodVariants' => $selectedPeriod
                ? $this->qurbanService->getPeriodVariants($selectedPeriod)
                : [],
            'qurbanPaymentSettings' => $this->qurbanService->getPublicPaymentSettings(),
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

        $availableCowsForMove = QurbanAnimal::query()
            ->where('period_id', $qurbanAnimal->period_id)
            ->whereKeyNot($qurbanAnimal->id)
            ->where('animal_type', QurbanAnimalType::Sapi->value)
            ->whereNotIn('status', [
                QurbanAnimalStatus::Cancelled->value,
                QurbanAnimalStatus::Slaughtered->value,
                QurbanAnimalStatus::Distributed->value,
            ])
            ->withSum('participants', 'share_count')
            ->orderBy('animal_code')
            ->get()
            ->map(function (QurbanAnimal $cow): array {
                $used = (int) ($cow->participants_sum_share_count ?? 0);

                return [
                    'id' => $cow->id,
                    'animal_code' => $cow->animal_code,
                    'variant_name' => $cow->variant_name ?? 'Sapi',
                    'label' => $cow->label,
                    'max_shares' => $cow->max_shares,
                    'shares_used' => $used,
                    'remaining_slots' => max(0, $cow->max_shares - $used),
                ];
            })
            ->filter(fn (array $cow): bool => $cow['remaining_slots'] > 0)
            ->values()
            ->all();

        return Inertia::render('Qurban/Show', [
            'animal' => $qurbanAnimal,
            'sharesUsed' => $sharesUsed,
            'sharesRemaining' => max(0, $qurbanAnimal->max_shares - $sharesUsed),
            'availableCowsForMove' => $availableCowsForMove,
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

    public function moveParticipant(
        Request $request,
        QurbanAnimal $qurbanAnimal,
        QurbanParticipant $qurbanParticipant
    ): RedirectResponse {
        if ($qurbanParticipant->qurban_animal_id !== $qurbanAnimal->id) {
            abort(404);
        }

        Gate::authorize('manageParticipants', $qurbanAnimal);

        $validated = $request->validate([
            'target_animal_id' => ['required', 'integer', 'exists:qurban_animals,id'],
            'cancel_empty_source' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'target_animal_id.required' => 'Pilih hewan sapi tujuan terlebih dahulu.',
        ]);

        $targetAnimal = QurbanAnimal::query()->findOrFail((int) $validated['target_animal_id']);
        Gate::authorize('manageParticipants', $targetAnimal);

        try {
            $result = $this->qurbanService->moveParticipantToAnimal(
                $qurbanAnimal,
                $qurbanParticipant,
                $targetAnimal,
                $request->user(),
                (bool) ($validated['cancel_empty_source'] ?? false),
                $validated['note'] ?? null
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['move' => $e->getMessage()]);
        }

        $message = "Peserta {$qurbanParticipant->participant_name} berhasil dipindahkan ke {$targetAnimal->animal_code}.";
        if ($result['source_cancelled']) {
            $message .= " Hewan asal {$qurbanAnimal->animal_code} otomatis ditandai dibatalkan karena kosong.";
        } elseif ($result['source_animal_empty']) {
            $message .= " Catatan: hewan asal {$qurbanAnimal->animal_code} kini kosong tanpa peserta.";
        }

        return back()->with('success', $message);
    }

    public function submissions(Request $request): Response
    {
        Gate::authorize('viewAny', QurbanAnimal::class);

        $periods = Period::query()
            ->where('type', PeriodType::IdulAdha->value)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name', 'type', 'is_active', 'settings']);

        $requestedPeriodId = $request->integer('period_id');
        $selectedPeriod = $requestedPeriodId > 0
            ? $periods->firstWhere('id', $requestedPeriodId)
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        $status = $request->string('status')->trim()->toString() ?: 'pending';
        if (! in_array($status, ['all', 'pending', 'verified', 'rejected'], true)) {
            $status = 'pending';
        }

        $search = $request->string('search')->trim()->toString();

        $submissions = QurbanSubmission::query()
            ->with([
                'targetAnimal:id,animal_code,animal_type,variant_name,label,max_shares,status',
                'verifier:id,name',
            ])
            ->when($selectedPeriod, fn ($q) => $q->where('period_id', $selectedPeriod->id))
            ->when(! $selectedPeriod, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("LOWER(COALESCE(reference_code, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(receipt_code, '')) LIKE ?", [$pattern])
                        ->orWhereRaw('LOWER(contact_name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(contact_phone) LIKE ?', [$pattern]);
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'verified' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (QurbanSubmission $s): array => [
                'id' => $s->id,
                'reference_code' => $s->reference_code,
                'receipt_code' => $s->receipt_code,
                'variant_key' => $s->variant_key,
                'variant_name' => $s->variant_name,
                'animal_type' => $s->animal_type->value,
                'animal_type_label' => $s->animal_type->label(),
                'registration_mode' => $s->registration_mode,
                'target_animal_id' => $s->target_animal_id,
                'target_animal' => $s->targetAnimal,
                'contact_name' => $s->contact_name,
                'contact_phone' => $s->contact_phone,
                'same_address' => $s->same_address,
                'primary_address' => $s->primary_address,
                'items' => $s->items,
                'share_count' => $s->share_count,
                'estimated_total_amount' => $s->estimated_total_amount,
                'payment_method' => $s->payment_method,
                'payment_plan' => $s->payment_plan,
                'declared_payment_amount' => $s->declared_payment_amount,
                'has_payment_proof' => $s->hasPaymentProof(),
                'payment_proof_url' => $s->hasPaymentProof()
                    ? route('qurban.submissions.payment-proof', $s)
                    : null,
                'status' => $s->status->value,
                'status_label' => $s->status->label(),
                'source' => $s->source->value,
                'source_label' => $s->source->label(),
                'reject_reason' => $s->reject_reason,
                'notes' => $s->notes,
                'verifier_name' => $s->verifier?->name,
                'verified_at' => $s->verified_at?->toIso8601String(),
                'created_at' => $s->created_at?->toIso8601String(),
            ]);

        $counts = $selectedPeriod ? [
            'pending' => QurbanSubmission::query()->where('period_id', $selectedPeriod->id)->where('status', 'pending')->count(),
            'verified' => QurbanSubmission::query()->where('period_id', $selectedPeriod->id)->where('status', 'verified')->count(),
            'rejected' => QurbanSubmission::query()->where('period_id', $selectedPeriod->id)->where('status', 'rejected')->count(),
        ] : ['pending' => 0, 'verified' => 0, 'rejected' => 0];

        $orgProfile = AppSetting::query()->where('key', 'org_profile')->value('value') ?? [];

        return Inertia::render('Qurban/Submissions', [
            'periods' => $periods->map(fn (Period $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'is_active' => $p->is_active,
            ])->values()->all(),
            'selectedPeriod' => $selectedPeriod ? [
                'id' => $selectedPeriod->id,
                'name' => $selectedPeriod->name,
                'type' => $selectedPeriod->type->value,
                'is_active' => $selectedPeriod->is_active,
            ] : null,
            'submissions' => $submissions,
            'counts' => $counts,
            'incompleteCows' => $selectedPeriod
                ? $this->qurbanService->getIncompleteCows($selectedPeriod->id, is_array($orgProfile) ? $orgProfile : [])
                : ['items' => [], 'count' => 0, 'total_remaining_slots' => 0, 'wa_offer_message' => ''],
            'periodVariants' => $selectedPeriod
                ? $this->qurbanService->getPeriodVariants($selectedPeriod)
                : [],
            'paymentStatuses' => array_map(
                fn (QurbanPaymentStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                QurbanPaymentStatus::cases()
            ),
            'filters' => [
                'period_id' => $selectedPeriod?->id,
                'status' => $status,
                'search' => $search,
            ],
            'canManage' => $request->user()->can('create', QurbanAnimal::class),
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }

    public function storeSubmission(StoreQurbanSubmissionRequest $request): RedirectResponse
    {
        Gate::authorize('create', QurbanAnimal::class);

        $validated = $request->validated();
        $period = Period::query()
            ->where('type', PeriodType::IdulAdha->value)
            ->findOrFail((int) $validated['period_id']);

        try {
            $submission = $this->qurbanService->submitSubmission(
                $period,
                $validated,
                $request->file('payment_proof'),
                $request->user()
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        if ($submission->status === VerificationStatus::Verified && $submission->targetAnimal) {
            return back()->with(
                'success',
                "Pendaftaran walk-in {$submission->reference_code} berhasil dialokasikan ke {$submission->targetAnimal->animal_code}."
            );
        }

        return back()->with('success', "Pengajuan {$submission->reference_code} berhasil disimpan ke antrean verifikasi.");
    }

    public function submissionPaymentProof(Request $request, QurbanSubmission $qurbanSubmission): BinaryFileResponse
    {
        Gate::authorize('viewAny', QurbanAnimal::class);

        $path = $qurbanSubmission->payment_proof_path;
        if (! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function verifySubmission(Request $request, QurbanSubmission $qurbanSubmission): RedirectResponse
    {
        Gate::authorize('create', QurbanAnimal::class);

        $validated = $request->validate([
            'allocation_mode' => ['required', Rule::in(['auto', 'existing', 'new'])],
            'target_animal_id' => ['nullable', 'integer', 'exists:qurban_animals,id'],
            'animal_label' => ['nullable', 'string', 'max:120'],
            'slaughter_date' => ['nullable', 'date'],
            'payment_status' => ['nullable', Rule::enum(QurbanPaymentStatus::class)],
            'declared_payment_amount' => ['nullable', 'integer', 'min:0', 'max:500000000'],
        ]);

        try {
            $verified = $this->qurbanService->verifySubmission($qurbanSubmission, $request->user(), $validated);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['verify' => $e->getMessage()]);
        }

        $code = $verified->targetAnimal?->animal_code ?? '-';

        return back()->with(
            'success',
            "Pengajuan {$verified->reference_code} diverifikasi ({$verified->receipt_code}) & masuk ke hewan {$code}."
        );
    }

    public function rejectSubmission(Request $request, QurbanSubmission $qurbanSubmission): RedirectResponse
    {
        Gate::authorize('create', QurbanAnimal::class);

        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ], [
            'reject_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $rejected = $this->qurbanService->rejectSubmission($qurbanSubmission, $request->user(), $validated['reject_reason']);
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['reject' => $e->getMessage()]);
        }

        return back()->with('success', "Pengajuan {$rejected->reference_code} ditolak.");
    }

    public function destroySubmission(Request $request, QurbanSubmission $qurbanSubmission): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $refCode = $qurbanSubmission->reference_code;
        $this->qurbanService->deleteSubmission($qurbanSubmission, $request->user());

        return back()->with('success', "Pengajuan {$refCode} berhasil diarsipkan.");
    }
}