<?php

namespace App\Services;

use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\TakjilDonation;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TakjilService
{
    private const DELIVERY_METHODS = ['diantar_donatur', 'diambil_panitia'];

    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function createManual(array $data, User $actor): TakjilDonation
    {
        $day = $this->validateRamadanDay((int) $data['ramadan_day']);
        $portionCount = $this->requirePositiveInt($data['portion_count'] ?? null, 'Jumlah porsi');
        $deliveryMethod = $this->validateDeliveryMethod($data['delivery_method'] ?? null);

        $donation = DB::transaction(function () use ($data, $day, $portionCount, $deliveryMethod, $actor): TakjilDonation {
            $period = Period::query()->findOrFail($data['period_id']);

            $donation = TakjilDonation::create([
                'period_id' => $period->id,
                'ramadan_day' => $day,
                'donation_date' => $data['donation_date'] ?? null,
                'donor_name' => trim((string) $data['donor_name']),
                'phone' => trim((string) $data['phone']),
                'address' => trim((string) $data['address']),
                'portion_count' => $portionCount,
                'menu_note' => trim((string) $data['menu_note']),
                'delivery_method' => $deliveryMethod,
                'status' => VerificationStatus::Verified,
                'source' => SubmissionSource::WalkIn,
                'reject_reason' => null,
                'created_by' => $actor->id,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'takjil.manual_created',
                $donation,
                null,
                [
                    'ramadan_day' => $donation->ramadan_day,
                    'donor_name' => $donation->donor_name,
                    'delivery_method' => $donation->delivery_method,
                    'status' => $donation->status->value,
                ],
                $actor
            );

            return $donation->load('period');
        });

        $this->forgetCalendarCache($donation->period_id);

        return $donation;
    }

    public function submitSelfService(array $data): TakjilDonation
    {
        $enabled = (bool) data_get(
            AppSetting::query()->where('key', 'self_service')->value('value'),
            'takjil_enabled',
            true
        );

        if (! $enabled) {
            throw new DomainException('Form pendaftaran donatur takjil mandiri sedang ditutup.');
        }

        $day = $this->validateRamadanDay((int) $data['ramadan_day']);
        $portionCount = $this->requirePositiveInt($data['portion_count'] ?? null, 'Jumlah porsi');
        $deliveryMethod = $this->validateDeliveryMethod($data['delivery_method'] ?? null);

        $donation = DB::transaction(function () use ($data, $day, $portionCount, $deliveryMethod): TakjilDonation {
            $period = Period::query()
                ->whereKey($data['period_id'])
                ->where('is_active', true)
                ->firstOrFail();

            $donation = TakjilDonation::create([
                'period_id' => $period->id,
                'ramadan_day' => $day,
                'donation_date' => $data['donation_date'] ?? null,
                'donor_name' => trim((string) $data['donor_name']),
                'phone' => trim((string) $data['phone']),
                'address' => trim((string) $data['address']),
                'portion_count' => $portionCount,
                'menu_note' => trim((string) $data['menu_note']),
                'delivery_method' => $deliveryMethod,
                'status' => VerificationStatus::Pending,
                'source' => SubmissionSource::SelfService,
                'reject_reason' => null,
                'created_by' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            $this->activityLog->log(
                'takjil.self_service_submitted',
                $donation,
                null,
                [
                    'ramadan_day' => $donation->ramadan_day,
                    'delivery_method' => $donation->delivery_method,
                    'status' => $donation->status->value,
                    'source' => $donation->source->value,
                ],
                null
            );

            return $donation->load('period');
        });

        $this->forgetCalendarCache($donation->period_id);

        return $donation;
    }

    public function verify(TakjilDonation $donation, User $actor): TakjilDonation
    {
        $verified = DB::transaction(function () use ($donation, $actor): TakjilDonation {
            $locked = TakjilDonation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya donasi takjil berstatus menunggu yang dapat diverifikasi.');
            }

            $oldStatus = $locked->status->value;

            $locked->update([
                'status' => VerificationStatus::Verified,
                'reject_reason' => null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'takjil.verified',
                $locked,
                ['status' => $oldStatus],
                ['status' => $locked->status->value],
                $actor
            );

            return $locked->load('period', 'verifier');
        });

        $this->forgetCalendarCache($verified->period_id);

        return $verified;
    }

    public function reject(TakjilDonation $donation, User $actor, string $reason): TakjilDonation
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $rejected = DB::transaction(function () use ($donation, $actor, $cleanReason): TakjilDonation {
            $locked = TakjilDonation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya donasi takjil berstatus menunggu yang dapat ditolak.');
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
                'takjil.rejected',
                $locked,
                $oldValues,
                [
                    'status' => $locked->status->value,
                    'reject_reason' => $locked->reject_reason,
                ],
                $actor
            );

            return $locked->load('period', 'verifier');
        });

        $this->forgetCalendarCache($rejected->period_id);

        return $rejected;
    }

    public function updateDonation(TakjilDonation $donation, array $data, User $actor): TakjilDonation
    {
        $updated = DB::transaction(function () use ($donation, $data, $actor): TakjilDonation {
            $locked = TakjilDonation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'ramadan_day' => $locked->ramadan_day,
                'donor_name' => $locked->donor_name,
                'phone' => $locked->phone,
                'address' => $locked->address,
                'portion_count' => $locked->portion_count,
                'menu_note' => $locked->menu_note,
                'delivery_method' => $locked->delivery_method,
            ];

            $locked->update([
                'ramadan_day' => array_key_exists('ramadan_day', $data)
                    ? $this->validateRamadanDay((int) $data['ramadan_day'])
                    : $locked->ramadan_day,
                'donation_date' => array_key_exists('donation_date', $data)
                    ? $data['donation_date']
                    : $locked->donation_date,
                'donor_name' => array_key_exists('donor_name', $data)
                    ? trim((string) $data['donor_name'])
                    : $locked->donor_name,
                'phone' => array_key_exists('phone', $data)
                    ? trim((string) $data['phone'])
                    : $locked->phone,
                'address' => array_key_exists('address', $data)
                    ? trim((string) $data['address'])
                    : $locked->address,
                'portion_count' => array_key_exists('portion_count', $data)
                    ? $this->requirePositiveInt($data['portion_count'], 'Jumlah porsi')
                    : $locked->portion_count,
                'menu_note' => array_key_exists('menu_note', $data)
                    ? trim((string) $data['menu_note'])
                    : $locked->menu_note,
                'delivery_method' => array_key_exists('delivery_method', $data)
                    ? $this->validateDeliveryMethod($data['delivery_method'])
                    : $locked->delivery_method,
            ]);

            $this->activityLog->log(
                'takjil.updated',
                $locked,
                $oldValues,
                [
                    'ramadan_day' => $locked->ramadan_day,
                    'donor_name' => $locked->donor_name,
                    'phone' => $locked->phone,
                    'address' => $locked->address,
                    'portion_count' => $locked->portion_count,
                    'menu_note' => $locked->menu_note,
                    'delivery_method' => $locked->delivery_method,
                ],
                $actor
            );

            return $locked->load('period');
        });

        $this->forgetCalendarCache($updated->period_id);

        return $updated;
    }

    public function softDelete(TakjilDonation $donation, User $actor): void
    {
        DB::transaction(function () use ($donation, $actor): void {
            $donation->delete();

            $this->activityLog->log(
                'takjil.deleted',
                $donation,
                ['deleted_at' => null],
                ['deleted_at' => $donation->deleted_at?->toIso8601String()],
                $actor
            );
        });

        $this->forgetCalendarCache($donation->period_id);
    }

    public function restore(TakjilDonation $donation, User $actor): TakjilDonation
    {
        $restored = DB::transaction(function () use ($donation, $actor): TakjilDonation {
            $oldDeletedAt = $donation->deleted_at?->toIso8601String();
            $donation->restore();

            $this->activityLog->log(
                'takjil.restored',
                $donation,
                ['deleted_at' => $oldDeletedAt],
                ['deleted_at' => null],
                $actor
            );

            return $donation->load('period');
        });

        $this->forgetCalendarCache($restored->period_id);

        return $restored;
    }

    /**
     * Kalender publik 30 hari Ramadan tanpa phone, address, menu_note, delivery_method, dan entri rejected.
     */
    public function getPublicCalendar(Period $period): array
    {
        $ttl = (int) data_get(
            AppSetting::query()->where('key', 'public_board')->value('value'),
            'cache_ttl_seconds',
            20
        );
        $ttl = max(5, $ttl);

        return Cache::remember($this->calendarCacheKey($period->id), now()->addSeconds($ttl), function () use ($period): array {
            $entries = TakjilDonation::query()
                ->select([
                    'id',
                    'ramadan_day',
                    'donation_date',
                    'donor_name',
                    'portion_count',
                    'status',
                ])
                ->where('period_id', $period->id)
                ->whereIn('status', [VerificationStatus::Verified, VerificationStatus::Pending])
                ->orderBy('ramadan_day')
                ->orderBy('created_at')
                ->get()
                ->groupBy('ramadan_day');

            $days = [];
            for ($day = 1; $day <= 30; $day++) {
                $dayEntries = $entries->get($day, collect());

                $days[] = [
                    'ramadan_day' => $day,
                    'donation_date' => $period->start_date?->copy()->addDays($day - 1)->toDateString(),
                    'donor_count' => $dayEntries->count(),
                    'verified_count' => $dayEntries->where('status', VerificationStatus::Verified)->count(),
                    'pending_count' => $dayEntries->where('status', VerificationStatus::Pending)->count(),
                    'entries' => $dayEntries->map(fn (TakjilDonation $entry): array => [
                        'id' => $entry->id,
                        'donor_name' => $entry->donor_name,
                        'portion_count' => $entry->portion_count,
                        'status' => $entry->status->value,
                        'status_label' => $entry->status->label(),
                    ])->values()->all(),
                ];
            }

            return [
                'period' => [
                    'id' => $period->id,
                    'name' => $period->name,
                ],
                'days' => $days,
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    public function forgetCalendarCache(int $periodId): void
    {
        Cache::forget($this->calendarCacheKey($periodId));
    }

    private function calendarCacheKey(int $periodId): string
    {
        return "takjil_calendar:period:{$periodId}";
    }

    private function validateRamadanDay(int $day): int
    {
        if ($day < 1 || $day > 30) {
            throw new InvalidArgumentException('Hari Ramadan harus berada di rentang 1 sampai 30.');
        }

        return $day;
    }

    private function validateDeliveryMethod(mixed $value): string
    {
        $method = trim((string) ($value ?? ''));

        if (! in_array($method, self::DELIVERY_METHODS, true)) {
            throw new InvalidArgumentException('Metode pengantaran/pengambilan takjil tidak valid.');
        }

        return $method;
    }

    private function requirePositiveInt(mixed $value, string $label): int
    {
        if ($value === null || $value === '') {
            throw new InvalidArgumentException("{$label} wajib diisi.");
        }

        $parsed = (int) $value;
        if ($parsed <= 0) {
            throw new InvalidArgumentException("{$label} harus lebih dari 0.");
        }

        return $parsed;
    }
}