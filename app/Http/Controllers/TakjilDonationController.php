<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Http\Requests\RejectSubmissionRequest;
use App\Http\Requests\StoreTakjilDonationRequest;
use App\Http\Requests\UpdateTakjilDonationRequest;
use App\Models\Period;
use App\Models\TakjilDonation;
use App\Services\TakjilService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class TakjilDonationController extends Controller
{
    public function __construct(
        private readonly TakjilService $takjilService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TakjilDonation::class);

        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $selectedPeriodId = $request->integer('period_id') ?: $activePeriod?->id;
        $status = $request->string('status')->trim()->toString();
        $ramadanDay = $request->integer('ramadan_day');
        $trashed = $request->string('trashed')->trim()->toString();

        $query = TakjilDonation::query()
            ->with([
                'creator:id,name',
                'verifier:id,name',
            ])
            ->when($selectedPeriodId, fn ($q) => $q->where('period_id', $selectedPeriodId))
            ->when(
                in_array($status, ['pending', 'verified', 'rejected'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($ramadanDay >= 1 && $ramadanDay <= 30, fn ($q) => $q->where('ramadan_day', $ramadanDay));

        if ($user->isAdmin() && $trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($user->isAdmin() && $trashed === 'with') {
            $query->withTrashed();
        }

        $donations = $query
            ->orderBy('ramadan_day')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $pendingCount = TakjilDonation::query()
            ->when($selectedPeriodId, fn ($q) => $q->where('period_id', $selectedPeriodId))
            ->where('status', VerificationStatus::Pending)
            ->count();

        $selectedPeriod = $selectedPeriodId ? Period::query()->find($selectedPeriodId) : null;

        return Inertia::render('Takjil/Index', [
            'donations' => $donations,
            'calendar' => $selectedPeriod ? $this->takjilService->getPublicCalendar($selectedPeriod) : null,
            'pendingCount' => $pendingCount,
            'periods' => Period::query()->orderByDesc('id')->get(['id', 'name', 'is_active', 'start_date']),
            'activePeriod' => $selectedPeriod,
            'filters' => [
                'period_id' => $selectedPeriodId,
                'status' => $status,
                'ramadan_day' => $ramadanDay >= 1 && $ramadanDay <= 30 ? $ramadanDay : null,
                'trashed' => $user->isAdmin() ? $trashed : '',
            ],
            'canCreate' => $user->can('create', TakjilDonation::class),
        ]);
    }

    public function store(StoreTakjilDonationRequest $request): RedirectResponse
    {
        Gate::authorize('create', TakjilDonation::class);

        try {
            $donation = $this->takjilService->createManual($request->validated(), $request->user());
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return back()->with('success', "Donatur takjil hari ke-{$donation->ramadan_day} berhasil ditambahkan.");
    }

    public function update(UpdateTakjilDonationRequest $request, TakjilDonation $takjilDonation): RedirectResponse
    {
        Gate::authorize('update', $takjilDonation);

        try {
            $this->takjilService->updateDonation($takjilDonation, $request->validated(), $request->user());
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Data donatur takjil berhasil diperbarui.');
    }

    public function verify(Request $request, TakjilDonation $takjilDonation): RedirectResponse
    {
        Gate::authorize('verify', $takjilDonation);

        try {
            $this->takjilService->verify($takjilDonation, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()]);
        }

        return back()->with('success', 'Donasi takjil berhasil diverifikasi.');
    }

    public function reject(RejectSubmissionRequest $request, TakjilDonation $takjilDonation): RedirectResponse
    {
        Gate::authorize('reject', $takjilDonation);

        try {
            $this->takjilService->reject(
                $takjilDonation,
                $request->user(),
                $request->validated('reject_reason')
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()]);
        }

        return back()->with('success', 'Pengajuan takjil telah ditolak.');
    }

    public function destroy(Request $request, TakjilDonation $takjilDonation): RedirectResponse
    {
        Gate::authorize('delete', $takjilDonation);

        $this->takjilService->softDelete($takjilDonation, $request->user());

        return back()->with('success', 'Donasi takjil berhasil diarsipkan (soft delete).');
    }

    public function restore(Request $request, TakjilDonation $takjilDonation): RedirectResponse
    {
        Gate::authorize('restore', $takjilDonation);

        $this->takjilService->restore($takjilDonation, $request->user());

        return back()->with('success', 'Donasi takjil berhasil dipulihkan.');
    }
}