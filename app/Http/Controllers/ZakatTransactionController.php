<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMedium;
use App\Enums\VerificationStatus;
use App\Enums\ZakatCategory;
use App\Http\Requests\RejectSubmissionRequest;
use App\Http\Requests\StoreZakatTransactionRequest;
use App\Http\Requests\UpdateZakatTransactionRequest;
use App\Models\Period;
use App\Models\ZakatTransaction;
use App\Services\ZakatService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ZakatTransactionController extends Controller
{
    public function __construct(
        private readonly ZakatService $zakatService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ZakatTransaction::class);

        $user = $request->user();
        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $selectedPeriodId = $request->integer('period_id') ?: $activePeriod?->id;
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $trashed = $request->string('trashed')->trim()->toString();

        $query = ZakatTransaction::query()
            ->with([
                'items',
                'creator:id,name',
                'verifier:id,name',
            ])
            ->when($selectedPeriodId, fn ($q) => $q->where('period_id', $selectedPeriodId))
            ->when(
                in_array($status, ['pending', 'verified', 'rejected'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(muzakki_name) LIKE ?', [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(receipt_code, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(ledger_ref, '')) LIKE ?", [$pattern]);
                });
            });

        if ($user->isAdmin() && $trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($user->isAdmin() && $trashed === 'with') {
            $query->withTrashed();
        }

        $transactions = $query
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ZakatTransaction $tx): array => array_merge($tx->toArray(), [
                'has_payment_proof' => $tx->hasPaymentProof(),
                'payment_proof_url' => $tx->hasPaymentProof()
                    ? route('zakat.payment-proof', $tx)
                    : null,
            ]));

        $pendingCount = ZakatTransaction::query()
            ->when($selectedPeriodId, fn ($q) => $q->where('period_id', $selectedPeriodId))
            ->where('status', VerificationStatus::Pending)
            ->count();

        $selectedPeriod = $selectedPeriodId ? Period::query()->find($selectedPeriodId) : null;

        return Inertia::render('Zakat/Index', [
            'transactions' => $transactions,
            'pendingCount' => $pendingCount,
            'periods' => Period::query()->orderByDesc('id')->get(['id', 'name', 'is_active', 'settings']),
            'activePeriod' => $selectedPeriod,
            'summary' => $selectedPeriod ? $this->zakatService->getPublicBoardSummary($selectedPeriod, 5) : null,
            'filters' => [
                'period_id' => $selectedPeriodId,
                'status' => $status,
                'search' => $search,
                'trashed' => $user->isAdmin() ? $trashed : '',
            ],
            'categories' => array_map(
                fn (ZakatCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
                ZakatCategory::cases()
            ),
            'mediums' => array_map(
                fn (PaymentMedium $m): array => ['value' => $m->value, 'label' => $m->label()],
                PaymentMedium::cases()
            ),
            'canCreate' => $user->can('create', ZakatTransaction::class),
        ]);
    }

    public function store(StoreZakatTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', ZakatTransaction::class);

        $validated = $request->validated();

        try {
            $transaction = $this->zakatService->createWalkIn(
                $validated,
                $validated['items'],
                $request->user(),
                $request->file('payment_proof')
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('zakat.show', $transaction)
            ->with('success', "Transaksi berhasil disimpan. Kuitansi {$transaction->receipt_code} terbit.");
    }

    public function show(ZakatTransaction $zakatTransaction): Response
    {
        Gate::authorize('view', $zakatTransaction);

        $zakatTransaction->load([
            'period:id,name,settings',
            'items',
            'creator:id,name',
            'verifier:id,name',
        ]);

        $receiptUrl = $zakatTransaction->status === VerificationStatus::Verified
            ? URL::signedRoute('receipts.show', ['zakatTransaction' => $zakatTransaction->id])
            : null;

        return Inertia::render('Zakat/Show', [
            'transaction' => array_merge($zakatTransaction->toArray(), [
                'has_payment_proof' => $zakatTransaction->hasPaymentProof(),
                'payment_proof_url' => $zakatTransaction->hasPaymentProof()
                    ? route('zakat.payment-proof', $zakatTransaction)
                    : null,
            ]),
            'receiptUrl' => $receiptUrl,
            'waShareUrl' => $receiptUrl ? $this->buildWhatsAppShareUrl($zakatTransaction, $receiptUrl) : null,
            'canUpdate' => Gate::allows('update', $zakatTransaction),
            'canVerify' => Gate::allows('verify', $zakatTransaction),
            'canReject' => Gate::allows('reject', $zakatTransaction),
            'canDelete' => Gate::allows('delete', $zakatTransaction),
        ]);
    }

    public function paymentProof(ZakatTransaction $zakatTransaction): StreamedResponse
    {
        Gate::authorize('view', $zakatTransaction);

        $path = $zakatTransaction->payment_proof_path;

        if (
            ! is_string($path)
            || $path === ''
            || ! str_starts_with($path, 'payment-proofs/')
            || str_contains($path, '..')
            || ! Storage::disk('local')->exists($path)
        ) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function update(UpdateZakatTransactionRequest $request, ZakatTransaction $zakatTransaction): RedirectResponse
    {
        Gate::authorize('update', $zakatTransaction);

        $validated = $request->validated();
        $items = $request->exists('items') ? ($validated['items'] ?? null) : null;

        try {
            $this->zakatService->updateTransaction(
                $zakatTransaction,
                $validated,
                $items,
                $request->user()
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Data transaksi zakat berhasil diperbarui.');
    }

    public function verify(Request $request, ZakatTransaction $zakatTransaction): RedirectResponse
    {
        Gate::authorize('verify', $zakatTransaction);

        $validated = $request->validate([
            'ledger_ref' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $verified = $this->zakatService->verify(
                $zakatTransaction,
                $request->user(),
                $validated['ledger_ref'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()]);
        }

        return redirect()
            ->route('zakat.show', $verified)
            ->with('success', "Transaksi diverifikasi. Nomor kuitansi {$verified->receipt_code} terbit.");
    }

    public function reject(RejectSubmissionRequest $request, ZakatTransaction $zakatTransaction): RedirectResponse
    {
        Gate::authorize('reject', $zakatTransaction);

        try {
            $this->zakatService->reject(
                $zakatTransaction,
                $request->user(),
                $request->validated('reject_reason')
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return back()->withErrors(['form' => $e->getMessage()]);
        }

        return back()->with('success', 'Pengajuan zakat telah ditolak dan tidak masuk papan rekap.');
    }

    public function destroy(Request $request, ZakatTransaction $zakatTransaction): RedirectResponse
    {
        Gate::authorize('delete', $zakatTransaction);

        $this->zakatService->softDelete($zakatTransaction, $request->user());

        return redirect()
            ->route('zakat.index')
            ->with('success', 'Transaksi berhasil diarsipkan (soft delete).');
    }

    public function restore(Request $request, ZakatTransaction $zakatTransaction): RedirectResponse
    {
        Gate::authorize('restore', $zakatTransaction);

        $this->zakatService->restore($zakatTransaction, $request->user());

        return back()->with('success', 'Transaksi berhasil dipulihkan.');
    }

    private function buildWhatsAppShareUrl(ZakatTransaction $transaction, string $receiptUrl): ?string
    {
        if ($transaction->phone === null || trim($transaction->phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $transaction->phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $totalRice = (float) $transaction->items
            ->where('payment_medium', PaymentMedium::Beras)
            ->sum(fn ($item) => (float) ($item->rice_kg ?? 0));

        $totalCash = (int) $transaction->items
            ->where('payment_medium', PaymentMedium::Uang)
            ->sum(fn ($item) => (int) ($item->cash_amount ?? 0));

        $parts = [];
        if ($totalRice > 0) {
            $parts[] = number_format($totalRice, 2, ',', '.').' kg beras';
        }
        if ($totalCash > 0) {
            $parts[] = 'Rp '.number_format($totalCash, 0, ',', '.');
        }

        $amountText = $parts !== [] ? implode(' + ', $parts) : '-';

        $message = "Assalamu'alaikum {$transaction->muzakki_name}.\n"
            ."Terima kasih, zakat/donasi Anda telah diterima & diverifikasi panitia Masjid Ar-Ridlo.\n"
            ."No. Kuitansi: {$transaction->receipt_code}\n"
            ."Total: {$amountText}\n"
            ."Bukti digital: {$receiptUrl}";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}