<?php

namespace App\Services;

use App\Enums\PaymentMedium;
use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use App\Enums\ZakatCategory;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\User;
use App\Models\ZakatTransaction;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class ZakatService
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function createWalkIn(
        array $data,
        array $items,
        User $actor,
        ?UploadedFile $paymentProof = null
    ): ZakatTransaction {
        $normalizedItems = $this->normalizeItems($items);
        $proofPath = $paymentProof?->store('payment-proofs', 'local');

        try {
            $transaction = DB::transaction(function () use ($data, $normalizedItems, $actor, $proofPath): ZakatTransaction {
                $period = Period::query()
                    ->whereKey($data['period_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $receiptCode = $this->generateReceiptCode($period);

                $transaction = ZakatTransaction::create([
                    'period_id' => $period->id,
                    'receipt_code' => $receiptCode,
                    'ledger_ref' => $this->nullableTrim($data['ledger_ref'] ?? null),
                    'muzakki_name' => trim((string) $data['muzakki_name']),
                    'phone' => trim((string) $data['phone']),
                    'rt_rw' => $this->nullableTrim($data['rt_rw'] ?? null),
                    'address' => trim((string) $data['address']),
                    'hide_address_on_board' => (bool) ($data['hide_address_on_board'] ?? false),
                    'show_on_board' => (bool) ($data['show_on_board'] ?? false),
                    'status' => VerificationStatus::Verified,
                    'source' => SubmissionSource::WalkIn,
                    'payment_proof_path' => $proofPath,
                    'reject_reason' => null,
                    'created_by' => $actor->id,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);

                $transaction->items()->createMany($normalizedItems);

                $this->activityLog->log(
                    'zakat.walk_in_created',
                    $transaction,
                    null,
                    [
                        'receipt_code' => $transaction->receipt_code,
                        'ledger_ref' => $transaction->ledger_ref,
                        'status' => $transaction->status->value,
                        'hide_address_on_board' => $transaction->hide_address_on_board,
                        'has_payment_proof' => $transaction->hasPaymentProof(),
                        'items_count' => count($normalizedItems),
                    ],
                    $actor
                );

                return $transaction->load('items', 'period');
            });
        } catch (Throwable $e) {
            if (is_string($proofPath) && $proofPath !== '') {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }

        $this->forgetPublicBoardCache($transaction->period_id);

        return $transaction;
    }

    public function submitSelfService(
        array $data,
        array $items,
        ?UploadedFile $paymentProof = null
    ): ZakatTransaction {
        $selfService = AppSetting::query()->where('key', 'self_service')->value('value');
        $enabled = (bool) data_get($selfService, 'zakat_enabled', true);

        if (! $enabled) {
            throw new DomainException('Form pengajuan zakat mandiri sedang ditutup.');
        }

        $normalizedItems = $this->normalizeItems($items);

        $riceEnabled = (bool) data_get($selfService, 'zakat_rice_enabled', true);
        $hasRiceItem = collect($normalizedItems)->contains(
            fn (array $item): bool => $item['payment_medium'] === PaymentMedium::Beras->value
        );

        if ($hasRiceItem && ! $riceEnabled) {
            throw new DomainException('Pengajuan zakat berupa beras secara mandiri saat ini sedang ditutup. Silakan serahkan langsung ke meja panitia.');
        }

        $hasCashItem = collect($normalizedItems)->contains(
            fn (array $item): bool => $item['payment_medium'] === PaymentMedium::Uang->value
        );

        if ($hasCashItem && $paymentProof === null) {
            throw new DomainException('Bukti pembayaran wajib diunggah jika terdapat setoran berupa uang.');
        }

        $proofPath = $paymentProof?->store('payment-proofs', 'local');

        try {
            return DB::transaction(function () use ($data, $normalizedItems, $proofPath): ZakatTransaction {
                $period = Period::query()
                    ->whereKey($data['period_id'])
                    ->where('is_active', true)
                    ->firstOrFail();

                $transaction = ZakatTransaction::create([
                    'period_id' => $period->id,
                    'receipt_code' => null,
                    'ledger_ref' => null,
                    'muzakki_name' => trim((string) $data['muzakki_name']),
                    'phone' => trim((string) $data['phone']),
                    'rt_rw' => $this->nullableTrim($data['rt_rw'] ?? null),
                    'address' => trim((string) $data['address']),
                    'hide_address_on_board' => (bool) ($data['hide_address_on_board'] ?? false),
                    'show_on_board' => (bool) ($data['show_on_board'] ?? false),
                    'status' => VerificationStatus::Pending,
                    'source' => SubmissionSource::SelfService,
                    'payment_proof_path' => $proofPath,
                    'reject_reason' => null,
                    'created_by' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                $transaction->items()->createMany($normalizedItems);

                $this->activityLog->log(
                    'zakat.self_service_submitted',
                    $transaction,
                    null,
                    [
                        'status' => $transaction->status->value,
                        'source' => $transaction->source->value,
                        'hide_address_on_board' => $transaction->hide_address_on_board,
                        'has_payment_proof' => $transaction->hasPaymentProof(),
                        'items_count' => count($normalizedItems),
                    ],
                    null
                );

                return $transaction->load('items', 'period');
            });
        } catch (Throwable $e) {
            if (is_string($proofPath) && $proofPath !== '') {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }
    }

    public function verify(ZakatTransaction $transaction, User $actor, ?string $ledgerRef = null): ZakatTransaction
    {
        $verified = DB::transaction(function () use ($transaction, $actor, $ledgerRef): ZakatTransaction {
            $locked = ZakatTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya transaksi berstatus menunggu yang dapat diverifikasi.');
            }

            $period = Period::query()
                ->whereKey($locked->period_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'status' => $locked->status->value,
                'receipt_code' => $locked->receipt_code,
                'ledger_ref' => $locked->ledger_ref,
            ];

            $resolvedLedgerRef = $ledgerRef !== null
                ? $this->nullableTrim($ledgerRef)
                : $locked->ledger_ref;

            $locked->update([
                'receipt_code' => $this->generateReceiptCode($period),
                'ledger_ref' => $resolvedLedgerRef,
                'status' => VerificationStatus::Verified,
                'reject_reason' => null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'zakat.verified',
                $locked,
                $oldValues,
                [
                    'status' => $locked->status->value,
                    'receipt_code' => $locked->receipt_code,
                    'ledger_ref' => $locked->ledger_ref,
                ],
                $actor
            );

            return $locked->load('items', 'period', 'verifier');
        });

        $this->forgetPublicBoardCache($verified->period_id);

        return $verified;
    }

    public function reject(ZakatTransaction $transaction, User $actor, string $reason): ZakatTransaction
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($transaction, $actor, $cleanReason): ZakatTransaction {
            $locked = ZakatTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya transaksi berstatus menunggu yang dapat ditolak.');
            }

            $oldValues = [
                'status' => $locked->status->value,
                'reject_reason' => $locked->reject_reason,
            ];

            $locked->update([
                'status' => VerificationStatus::Rejected,
                'reject_reason' => $cleanReason,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'zakat.rejected',
                $locked,
                $oldValues,
                [
                    'status' => $locked->status->value,
                    'reject_reason' => $locked->reject_reason,
                ],
                $actor
            );

            return $locked->load('items', 'period', 'verifier');
        });
    }

    public function updateTransaction(
        ZakatTransaction $transaction,
        array $data,
        ?array $items,
        User $actor
    ): ZakatTransaction {
        $normalizedItems = $items !== null ? $this->normalizeItems($items) : null;

        $updated = DB::transaction(function () use ($transaction, $data, $normalizedItems, $actor): ZakatTransaction {
            $locked = ZakatTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'ledger_ref' => $locked->ledger_ref,
                'muzakki_name' => $locked->muzakki_name,
                'phone' => $locked->phone,
                'rt_rw' => $locked->rt_rw,
                'address' => $locked->address,
                'show_on_board' => $locked->show_on_board,
                'hide_address_on_board' => $locked->hide_address_on_board,
            ];

            $locked->update([
                'ledger_ref' => array_key_exists('ledger_ref', $data)
                    ? $this->nullableTrim($data['ledger_ref'])
                    : $locked->ledger_ref,
                'muzakki_name' => array_key_exists('muzakki_name', $data)
                    ? trim((string) $data['muzakki_name'])
                    : $locked->muzakki_name,
                'phone' => array_key_exists('phone', $data)
                    ? trim((string) $data['phone'])
                    : $locked->phone,
                'rt_rw' => array_key_exists('rt_rw', $data)
                    ? $this->nullableTrim($data['rt_rw'])
                    : $locked->rt_rw,
                'address' => array_key_exists('address', $data)
                    ? trim((string) $data['address'])
                    : $locked->address,
                'show_on_board' => array_key_exists('show_on_board', $data)
                    ? (bool) $data['show_on_board']
                    : $locked->show_on_board,
                'hide_address_on_board' => array_key_exists('hide_address_on_board', $data)
                    ? (bool) $data['hide_address_on_board']
                    : $locked->hide_address_on_board,
            ]);

            if ($normalizedItems !== null) {
                $locked->items()->delete();
                $locked->items()->createMany($normalizedItems);
            }

            $newValues = [
                'ledger_ref' => $locked->ledger_ref,
                'muzakki_name' => $locked->muzakki_name,
                'phone' => $locked->phone,
                'rt_rw' => $locked->rt_rw,
                'address' => $locked->address,
                'show_on_board' => $locked->show_on_board,
                'hide_address_on_board' => $locked->hide_address_on_board,
            ];

            if ($normalizedItems !== null) {
                $newValues['items_count'] = count($normalizedItems);
            }

            $this->activityLog->log('zakat.updated', $locked, $oldValues, $newValues, $actor);

            return $locked->load('items', 'period');
        });

        $this->forgetPublicBoardCache($updated->period_id);

        return $updated;
    }

    public function softDelete(ZakatTransaction $transaction, User $actor): void
    {
        DB::transaction(function () use ($transaction, $actor): void {
            $oldValues = [
                'receipt_code' => $transaction->receipt_code,
                'status' => $transaction->status->value,
                'deleted_at' => null,
            ];

            $transaction->delete();

            $this->activityLog->log(
                'zakat.deleted',
                $transaction,
                $oldValues,
                ['deleted_at' => $transaction->deleted_at?->toIso8601String()],
                $actor
            );
        });

        $this->forgetPublicBoardCache($transaction->period_id);
    }

    public function restore(ZakatTransaction $transaction, User $actor): ZakatTransaction
    {
        $restored = DB::transaction(function () use ($transaction, $actor): ZakatTransaction {
            $oldDeletedAt = $transaction->deleted_at?->toIso8601String();
            $transaction->restore();

            $this->activityLog->log(
                'zakat.restored',
                $transaction,
                ['deleted_at' => $oldDeletedAt],
                ['deleted_at' => null],
                $actor
            );

            return $transaction->load('items', 'period');
        });

        $this->forgetPublicBoardCache($restored->period_id);

        return $restored;
    }

   /**
     * Ringkasan papan publik ter-cache tanpa kolom PII mentah (phone, rt_rw, ledger_ref, note, payment_proof_path).
     */
    public function getPublicBoardSummary(Period $period, int $limit = 20): array
    {
        $boardSetting = AppSetting::query()->where('key', 'public_board')->value('value');
        $ttl = max(5, (int) data_get($boardSetting, 'cache_ttl_seconds', 20));
        $showMuzakkiList = (bool) data_get($boardSetting, 'show_muzakki_list', true);
        $cacheLimit = 20;

        $cacheKey = $this->publicBoardCacheKey($period->id);

        $summary = Cache::remember($cacheKey, now()->addSeconds($ttl), function () use ($period, $cacheLimit): array {
            $totalTransactions = ZakatTransaction::query()
                ->where('period_id', $period->id)
                ->where('status', VerificationStatus::Verified)
                ->count();

            $aggregateRows = DB::table('zakat_transaction_items as items')
                ->join('zakat_transactions as tx', 'tx.id', '=', 'items.zakat_transaction_id')
                ->where('tx.period_id', $period->id)
                ->where('tx.status', VerificationStatus::Verified->value)
                ->whereNull('tx.deleted_at')
                ->groupBy('items.category', 'items.payment_medium')
                ->selectRaw('
                    items.category,
                    items.payment_medium,
                    COALESCE(SUM(items.qty), 0) as total_qty,
                    COALESCE(SUM(items.rice_kg), 0) as total_rice_kg,
                    COALESCE(SUM(items.cash_amount), 0) as total_cash_amount
                ')
                ->get();

            $byCategory = [];
            foreach (ZakatCategory::cases() as $category) {
                $byCategory[$category->value] = [
                    'label' => $category->label(),
                    'qty' => 0,
                    'rice_kg' => 0.0,
                    'cash_amount' => 0,
                ];
            }

            $totalRiceKg = 0.0;
            $totalCashAmount = 0;
            $totalFitrahJiwa = 0;

            foreach ($aggregateRows as $row) {
                $cat = (string) $row->category;
                $medium = (string) $row->payment_medium;
                $qty = (int) $row->total_qty;
                $rice = round((float) $row->total_rice_kg, 2);
                $cash = (int) $row->total_cash_amount;

                if (isset($byCategory[$cat])) {
                    $byCategory[$cat]['qty'] += $qty;
                }

                if ($cat === ZakatCategory::ZakatFitrah->value) {
                    $totalFitrahJiwa += $qty;
                }

                if ($medium === PaymentMedium::Beras->value) {
                    $totalRiceKg += $rice;
                    if (isset($byCategory[$cat])) {
                        $byCategory[$cat]['rice_kg'] = round($byCategory[$cat]['rice_kg'] + $rice, 2);
                    }
                } elseif ($medium === PaymentMedium::Uang->value) {
                    $totalCashAmount += $cash;
                    if (isset($byCategory[$cat])) {
                        $byCategory[$cat]['cash_amount'] += $cash;
                    }
                }
            }

            return [
                'period' => [
                    'id' => $period->id,
                    'name' => $period->name,
                ],
                'total_transactions' => $totalTransactions,
                'total_fitrah_jiwa' => $totalFitrahJiwa,
                'total_rice_kg' => round($totalRiceKg, 2),
                'total_cash_amount' => $totalCashAmount,
                'by_category' => $byCategory,
                'recent' => $this->queryRecentPublicMuzakki($period, $cacheLimit),
                'generated_at' => now()->toIso8601String(),
            ];
        });

        // Potong & terapkan toggle privasi di luar cache agar semua pemanggil (limit 0, 5, 20) aman berbagi 1 cache key
        if (! $showMuzakkiList || $limit <= 0) {
            $summary['recent'] = [];
        } elseif ($limit <= $cacheLimit) {
            $summary['recent'] = array_slice($summary['recent'] ?? [], 0, $limit);
        } else {
            $summary['recent'] = $this->queryRecentPublicMuzakki($period, $limit);
        }

        $summary['show_muzakki_list'] = $showMuzakkiList;

        return $summary;
    }

    private function queryRecentPublicMuzakki(Period $period, int $limit): array
    {
        return ZakatTransaction::query()
            ->with(['items' => function ($query): void {
                $query->select([
                    'id',
                    'zakat_transaction_id',
                    'category',
                    'payment_medium',
                    'qty',
                    'rice_kg',
                    'cash_amount',
                ]);
            }])
            ->select([
                'id',
                'muzakki_name',
                'address',
                'hide_address_on_board',
                'show_on_board',
                'verified_at',
            ])
            ->where('period_id', $period->id)
            ->where('status', VerificationStatus::Verified)
            ->orderByDesc('verified_at')
            ->limit($limit)
            ->get()
            ->map(fn (ZakatTransaction $tx): array => [
                'id' => $tx->id,
                'display_name' => $tx->displayName(),
                'display_address' => $tx->displayAddress(),
                'verified_at' => $tx->verified_at?->toIso8601String(),
                'items' => $tx->items->map(fn ($item): array => [
                    'category' => $item->category->value,
                    'category_label' => $item->category->label(),
                    'payment_medium' => $item->payment_medium->value,
                    'qty' => $item->qty,
                    'rice_kg' => $item->rice_kg !== null ? (float) $item->rice_kg : null,
                    'cash_amount' => $item->cash_amount,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
    
    public function forgetPublicBoardCache(int $periodId): void
    {
        Cache::forget($this->publicBoardCacheKey($periodId));
    }

    private function publicBoardCacheKey(int $periodId): string
    {
        return "public_board:period:{$periodId}";
    }

    private function generateReceiptCode(Period $period): string
    {
        $year = $period->start_date?->year
            ?? (preg_match('/\b(20\d{2})\b/', $period->name, $matches) ? (int) $matches[1] : (int) now()->year);

        $prefix = "ZKT-{$year}-";

        $maxSequence = ZakatTransaction::withTrashed()
            ->whereNotNull('receipt_code')
            ->where('receipt_code', 'like', $prefix.'%')
            ->pluck('receipt_code')
            ->map(fn (string $code): int => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    private function normalizeItems(array $items): array
    {
        if ($items === []) {
            throw new InvalidArgumentException('Minimal harus ada 1 rincian setoran.');
        }

        return array_values(array_map(function (array $item): array {
            $category = $item['category'] instanceof ZakatCategory
                ? $item['category']
                : ZakatCategory::from((string) ($item['category'] ?? ''));

            $medium = $item['payment_medium'] instanceof PaymentMedium
                ? $item['payment_medium']
                : PaymentMedium::from((string) ($item['payment_medium'] ?? ''));

            $qty = isset($item['qty']) && $item['qty'] !== '' ? (int) $item['qty'] : null;
            if ($qty !== null && $qty <= 0) {
                throw new InvalidArgumentException('Jumlah jiwa atau hari harus lebih dari 0.');
            }

            $riceKg = null;
            $cashAmount = null;

            if ($medium === PaymentMedium::Beras) {
                $riceKg = isset($item['rice_kg']) && $item['rice_kg'] !== ''
                    ? round((float) $item['rice_kg'], 2)
                    : null;

                if ($riceKg === null || $riceKg <= 0) {
                    throw new InvalidArgumentException('Berat beras (kg) wajib diisi dan lebih dari 0.');
                }
            } else {
                $cashAmount = isset($item['cash_amount']) && $item['cash_amount'] !== ''
                    ? (int) $item['cash_amount']
                    : null;

                if ($cashAmount === null || $cashAmount <= 0) {
                    throw new InvalidArgumentException('Nominal uang (Rp) wajib diisi dan lebih dari 0.');
                }
            }

            return [
                'category' => $category->value,
                'payment_medium' => $medium->value,
                'qty' => $qty,
                'rice_kg' => $riceKg,
                'cash_amount' => $cashAmount,
                'note' => $this->nullableTrim($item['note'] ?? null),
            ];
        }, $items));
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}