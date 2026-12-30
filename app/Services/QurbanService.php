<?php

namespace App\Services;

use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Enums\QurbanPaymentStatus;
use App\Enums\SubmissionSource;
use App\Enums\VerificationStatus;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanParticipant;
use App\Models\QurbanSubmission;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class QurbanService
{
    public const ACCESS_CACHE_KEY = 'settings.qurban_access';

    public const BOARD_CACHE_PREFIX = 'public_qurban_board:period:';

    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function getAccessSettings(): array
    {
        return Cache::rememberForever(self::ACCESS_CACHE_KEY, function (): array {
            $value = AppSetting::query()->where('key', 'qurban_access')->value('value');

            return [
                'allow_operator' => (bool) data_get($value, 'allow_operator', false),
                'allow_pengawas' => (bool) data_get($value, 'allow_pengawas', false),
            ];
        });
    }

    public function forgetAccessCache(): void
    {
        Cache::forget(self::ACCESS_CACHE_KEY);
    }

    public function forgetPublicBoardCache(int $periodId): void
    {
        Cache::forget(self::BOARD_CACHE_PREFIX.$periodId);
    }

    public function getPaymentSettings(): array
    {
        $value = AppSetting::query()->where('key', 'qurban_payment_qris')->value('value');
        $raw = is_array($value) ? $value : [];

        return [
            'qris_image_path' => $this->trimOrNull($raw['qris_image_path'] ?? null),
            'qris_label' => $this->trimOrNull($raw['qris_label'] ?? null),
            'bank_account_info' => $this->trimOrNull($raw['bank_account_info'] ?? null),
            'min_dp_per_share' => max(0, (int) ($raw['min_dp_per_share'] ?? 500000)),
            'min_dp_per_whole_goat' => max(0, (int) ($raw['min_dp_per_whole_goat'] ?? 300000)),
            'allow_on_site_payment' => array_key_exists('allow_on_site_payment', $raw)
                ? (bool) $raw['allow_on_site_payment']
                : true,
        ];
    }

    public function getPublicPaymentSettings(): array
    {
        $settings = $this->getPaymentSettings();
        $path = $settings['qris_image_path'];

        return [
            'qris_image_url' => (is_string($path) && $path !== '' && Storage::disk('public')->exists($path))
                ? Storage::disk('public')->url($path)
                : null,
            'qris_label' => $settings['qris_label'],
            'bank_account_info' => $settings['bank_account_info'],
            'min_dp_per_share' => $settings['min_dp_per_share'],
            'min_dp_per_whole_goat' => $settings['min_dp_per_whole_goat'],
            'allow_on_site_payment' => $settings['allow_on_site_payment'],
        ];
    }

    /**
     * Daftar 3 varian standar Idul Adha + varian tambahan manual dari period.settings.
     */
    public function getPeriodVariants(Period $period): array
    {
        $prices = is_array(data_get($period->settings, 'qurban_prices'))
            ? data_get($period->settings, 'qurban_prices')
            : [];

        $paymentSettings = $this->getPaymentSettings();
        $fallbackMinDpShare = $paymentSettings['min_dp_per_share'];
        $fallbackMinDpGoat = $paymentSettings['min_dp_per_whole_goat'];

        $variants = [
            $this->buildVariantPayload(
                key: 'sapi_hitam',
                name: 'Sapi Hitam',
                animalKind: QurbanAnimalType::Sapi->value,
                maxShares: 7,
                wholePrice: $this->nullableInt(data_get($prices, 'sapi_hitam.whole_price')),
                sharePrice: $this->nullableInt(data_get($prices, 'sapi_hitam.share_price')),
                isStandard: true,
                minDp: $this->nullableInt(data_get($prices, 'sapi_hitam.min_dp')),
                fallbackMinDp: $fallbackMinDpShare,
            ),
            $this->buildVariantPayload(
                key: 'sapi_coklat',
                name: 'Sapi Coklat',
                animalKind: QurbanAnimalType::Sapi->value,
                maxShares: 7,
                wholePrice: $this->nullableInt(data_get($prices, 'sapi_coklat.whole_price')),
                sharePrice: $this->nullableInt(data_get($prices, 'sapi_coklat.share_price')),
                isStandard: true,
                minDp: $this->nullableInt(data_get($prices, 'sapi_coklat.min_dp')),
                fallbackMinDp: $fallbackMinDpShare,
            ),
            $this->buildVariantPayload(
                key: 'kambing',
                name: 'Kambing',
                animalKind: QurbanAnimalType::Kambing->value,
                maxShares: 1,
                wholePrice: $this->nullableInt(data_get($prices, 'kambing.whole_price')),
                sharePrice: null,
                isStandard: true,
                minDp: $this->nullableInt(data_get($prices, 'kambing.min_dp')),
                fallbackMinDp: $fallbackMinDpGoat,
            ),
        ];

        $customVariants = data_get($period->settings, 'qurban_custom_variants');
        if (is_array($customVariants)) {
            foreach ($customVariants as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $key = $this->trimOrNull($item['key'] ?? null);
                $name = $this->trimOrNull($item['name'] ?? null);
                $kind = $this->trimOrNull($item['animal_kind'] ?? null);

                if (! $key || ! $name || ! $kind || QurbanAnimalType::tryFrom($kind) === null) {
                    continue;
                }

                $maxShares = $kind === QurbanAnimalType::Sapi->value
                    ? max(1, min(20, (int) ($item['max_shares'] ?? 7)))
                    : 1;

                $fallbackCustomMinDp = $kind === QurbanAnimalType::Sapi->value
                    ? $fallbackMinDpShare
                    : $fallbackMinDpGoat;

                $variants[] = $this->buildVariantPayload(
                    key: $key,
                    name: $name,
                    animalKind: $kind,
                    maxShares: $maxShares,
                    wholePrice: $this->nullableInt($item['whole_price'] ?? null),
                    sharePrice: $maxShares > 1 ? $this->nullableInt($item['share_price'] ?? null) : null,
                    isStandard: false,
                    minDp: $this->nullableInt($item['min_dp'] ?? null),
                    fallbackMinDp: $fallbackCustomMinDp,
                );
            }
        }

        return $variants;
    }

    public function resolveVariant(Period $period, string $variantKey): array
    {
        $needle = trim($variantKey);
        foreach ($this->getPeriodVariants($period) as $variant) {
            if ($variant['key'] === $needle) {
                return $variant;
            }
        }

        throw new DomainException('Varian hewan qurban yang dipilih tidak ditemukan pada periode ini.');
    }

    public function getPublicBoardSummary(Period $period): array
    {
        $boardSetting = AppSetting::query()->where('key', 'public_board')->value('value');
        $ttlSeconds = max(5, min(300, (int) data_get($boardSetting, 'cache_ttl_seconds', 20)));
        $showQurbanList = (bool) data_get($boardSetting, 'show_qurban_list', true);

        $summary = Cache::remember(
            self::BOARD_CACHE_PREFIX.$period->id,
            now()->addSeconds($ttlSeconds),
            fn (): array => $this->buildPublicBoardSummary($period)
        );

        $summary['show_qurban_list'] = $showQurbanList;
        if (! $showQurbanList) {
            $summary['animals'] = [];
        }

        return $summary;
    }

    public function formatPublicAnimal(QurbanAnimal $animal): array
    {
        $participants = $animal->relationLoaded('participants')
            ? $animal->participants
            : collect();

        $sharesUsed = (int) $participants->sum('share_count');

        return [
            'id' => $animal->id,
            'animal_code' => $animal->animal_code,
            'animal_type' => $animal->animal_type->value,
            'animal_type_label' => $animal->animal_type->label(),
            'variant_key' => $animal->variant_key,
            'variant_name' => $animal->variant_name,
            'label' => $animal->label,
            'max_shares' => $animal->max_shares,
            'shares_used' => $sharesUsed,
            'remaining_slots' => max(0, $animal->max_shares - $sharesUsed),
            'slaughter_date' => $animal->slaughter_date?->toDateString(),
            'status' => $animal->status->value,
            'status_label' => $animal->status->label(),
            'participants' => $participants->map(fn (QurbanParticipant $p): array => [
                'display_name' => $p->show_on_board ? $p->participant_name : 'Hamba Allah',
                'display_on_behalf_of' => $p->show_on_board ? $p->on_behalf_of : null,
                'display_address' => ($p->show_on_board && ! $p->hide_address_on_board) ? $p->address : null,
                'share_count' => $p->share_count,
            ])->values()->all(),
        ];
    }

    /**
     * Daftar sapi patungan yang masih kurang slot (non-paginasi) untuk banner admin + pesan WA penawaran.
     */
    public function getIncompleteCows(int $periodId, array $orgProfile = []): array
    {
        $cows = QurbanAnimal::query()
            ->where('period_id', $periodId)
            ->where('animal_type', QurbanAnimalType::Sapi->value)
            ->whereNotIn('status', [
                QurbanAnimalStatus::Cancelled->value,
                QurbanAnimalStatus::Slaughtered->value,
                QurbanAnimalStatus::Distributed->value,
            ])
            ->withSum('participants', 'share_count')
            ->get()
            ->map(function (QurbanAnimal $cow): array {
                $used = (int) ($cow->participants_sum_share_count ?? 0);
                $remaining = max(0, $cow->max_shares - $used);

                return [
                    'id' => $cow->id,
                    'animal_code' => $cow->animal_code,
                    'variant_key' => $cow->variant_key,
                    'variant_name' => $cow->variant_name ?? 'Sapi',
                    'label' => $cow->label,
                    'max_shares' => $cow->max_shares,
                    'shares_used' => $used,
                    'remaining_slots' => $remaining,
                    'slaughter_date' => $cow->slaughter_date?->toDateString(),
                    'status' => $cow->status->value,
                    'status_label' => $cow->status->label(),
                ];
            })
            ->filter(fn (array $cow): bool => $cow['remaining_slots'] > 0)
            ->sortBy([
                ['shares_used', 'desc'],
                ['animal_code', 'asc'],
            ])
            ->values()
            ->all();

        $totalRemaining = (int) array_sum(array_column($cows, 'remaining_slots'));

        return [
            'items' => $cows,
            'count' => count($cows),
            'total_remaining_slots' => $totalRemaining,
            'wa_offer_message' => $this->buildIncompleteCowsWaMessage($cows, $orgProfile),
        ];
    }

    /**
     * Versi publik aman (tanpa data privat) sapi patungan kurang slot untuk /info-qurban & /ajukan-qurban.
     */
    public function getPublicIncompleteCows(int $periodId): array
    {
        return array_map(
            fn (array $cow): array => [
                'id' => $cow['id'],
                'animal_code' => $cow['animal_code'],
                'variant_key' => $cow['variant_key'],
                'variant_name' => $cow['variant_name'],
                'label' => $cow['label'],
                'max_shares' => $cow['max_shares'],
                'shares_used' => $cow['shares_used'],
                'remaining_slots' => $cow['remaining_slots'],
                'slaughter_date' => $cow['slaughter_date'],
            ],
            $this->getIncompleteCows($periodId)['items']
        );
    }

    public function createAnimal(array $data, User $actor): QurbanAnimal
    {
        $animal = DB::transaction(function () use ($data, $actor): QurbanAnimal {
            $periodId = (int) $data['period_id'];
            $type = QurbanAnimalType::from($data['animal_type']);
            $code = isset($data['animal_code']) && trim((string) $data['animal_code']) !== ''
                ? mb_strtoupper(trim((string) $data['animal_code']))
                : $this->generateAnimalCode($periodId, $type);

            $maxShares = isset($data['max_shares']) && $type === QurbanAnimalType::Sapi
                ? max(1, min(20, (int) $data['max_shares']))
                : $type->defaultMaxShares();

            $animal = QurbanAnimal::create([
                'period_id' => $periodId,
                'animal_code' => $code,
                'animal_type' => $type,
                'variant_key' => $this->trimOrNull($data['variant_key'] ?? null),
                'variant_name' => $this->trimOrNull($data['variant_name'] ?? null),
                'max_shares' => $maxShares,
                'label' => $this->trimOrNull($data['label'] ?? null),
                'estimated_weight_kg' => $data['estimated_weight_kg'] ?? null,
                'price_amount' => $data['price_amount'] ?? null,
                'slaughter_date' => $data['slaughter_date'] ?? null,
                'status' => $data['status'],
                'notes' => $this->trimOrNull($data['notes'] ?? null),
                'created_by' => $actor->id,
            ]);

            $this->activityLog->log(
                'qurban.animal_created',
                $animal,
                null,
                [
                    'period_id' => $animal->period_id,
                    'animal_code' => $animal->animal_code,
                    'animal_type' => $animal->animal_type->value,
                    'variant_key' => $animal->variant_key,
                    'max_shares' => $animal->max_shares,
                    'status' => $animal->status->value,
                ],
                $actor
            );

            return $animal;
        });

        $this->forgetPublicBoardCache($animal->period_id);

        return $animal;
    }

    public function updateAnimal(QurbanAnimal $animal, array $data, User $actor): QurbanAnimal
    {
        $updated = DB::transaction(function () use ($animal, $data, $actor): QurbanAnimal {
            $locked = QurbanAnimal::query()->lockForUpdate()->findOrFail($animal->id);
            $newType = QurbanAnimalType::from($data['animal_type']);
            $newMaxShares = array_key_exists('max_shares', $data) && $newType === QurbanAnimalType::Sapi
                ? max(1, min(20, (int) $data['max_shares']))
                : ($locked->animal_type === $newType ? $locked->max_shares : $newType->defaultMaxShares());

            $currentShares = (int) $locked->participants()->sum('share_count');

            if ($currentShares > $newMaxShares) {
                throw new DomainException(
                    "Tidak dapat mengubah jenis/kapasitas hewan ke {$newType->label()} karena sudah terisi {$currentShares} bagian (maksimal {$newMaxShares})."
                );
            }

            $oldValues = [
                'animal_code' => $locked->animal_code,
                'animal_type' => $locked->animal_type->value,
                'variant_key' => $locked->variant_key,
                'variant_name' => $locked->variant_name,
                'max_shares' => $locked->max_shares,
                'label' => $locked->label,
                'estimated_weight_kg' => $locked->estimated_weight_kg,
                'price_amount' => $locked->price_amount,
                'slaughter_date' => $locked->slaughter_date?->toDateString(),
                'status' => $locked->status->value,
                'notes' => $locked->notes,
            ];

            $newCode = isset($data['animal_code']) && trim((string) $data['animal_code']) !== ''
                ? mb_strtoupper(trim((string) $data['animal_code']))
                : $locked->animal_code;

            $locked->update([
                'animal_code' => $newCode,
                'animal_type' => $newType,
                'variant_key' => array_key_exists('variant_key', $data)
                    ? $this->trimOrNull($data['variant_key'])
                    : $locked->variant_key,
                'variant_name' => array_key_exists('variant_name', $data)
                    ? $this->trimOrNull($data['variant_name'])
                    : $locked->variant_name,
                'max_shares' => $newMaxShares,
                'label' => $this->trimOrNull($data['label'] ?? null),
                'estimated_weight_kg' => $data['estimated_weight_kg'] ?? null,
                'price_amount' => $data['price_amount'] ?? null,
                'slaughter_date' => $data['slaughter_date'] ?? null,
                'status' => $data['status'],
                'notes' => $this->trimOrNull($data['notes'] ?? null),
            ]);

            $this->activityLog->log(
                'qurban.animal_updated',
                $locked,
                $oldValues,
                [
                    'animal_code' => $locked->animal_code,
                    'animal_type' => $locked->animal_type->value,
                    'variant_key' => $locked->variant_key,
                    'variant_name' => $locked->variant_name,
                    'max_shares' => $locked->max_shares,
                    'label' => $locked->label,
                    'estimated_weight_kg' => $locked->estimated_weight_kg,
                    'price_amount' => $locked->price_amount,
                    'slaughter_date' => $locked->slaughter_date?->toDateString(),
                    'status' => $locked->status->value,
                    'notes' => $locked->notes,
                ],
                $actor
            );

            return $locked;
        });

        $this->forgetPublicBoardCache($updated->period_id);

        return $updated;
    }

    public function deleteAnimal(QurbanAnimal $animal, User $actor): void
    {
        DB::transaction(function () use ($animal, $actor): void {
            $oldValues = [
                'animal_code' => $animal->animal_code,
                'status' => $animal->status->value,
            ];

            $animal->delete();

            $this->activityLog->log(
                'qurban.animal_deleted',
                $animal,
                $oldValues,
                ['deleted_at' => $animal->deleted_at?->toIso8601String()],
                $actor
            );
        });

        $this->forgetPublicBoardCache($animal->period_id);
    }

    public function restoreAnimal(QurbanAnimal $animal, User $actor): void
    {
        DB::transaction(function () use ($animal, $actor): void {
            $animal->restore();

            $this->activityLog->log(
                'qurban.animal_restored',
                $animal,
                ['deleted_at' => 'archived'],
                ['deleted_at' => null, 'animal_code' => $animal->animal_code],
                $actor
            );
        });

        $this->forgetPublicBoardCache($animal->period_id);
    }

    public function addParticipant(QurbanAnimal $animal, array $data, User $actor): QurbanParticipant
    {
        $participant = DB::transaction(function () use ($animal, $data, $actor): QurbanParticipant {
            $lockedAnimal = QurbanAnimal::query()->lockForUpdate()->findOrFail($animal->id);

            if ($lockedAnimal->status === QurbanAnimalStatus::Cancelled) {
                throw new DomainException('Tidak dapat menambahkan peserta pada hewan yang sudah dibatalkan.');
            }

            $shareCount = (int) $data['share_count'];
            $used = (int) $lockedAnimal->participants()->sum('share_count');
            $remaining = $lockedAnimal->max_shares - $used;

            if ($shareCount > $remaining) {
                throw new DomainException(
                    "Sisa slot hewan {$lockedAnimal->animal_code} tinggal {$remaining} bagian (maksimal {$lockedAnimal->max_shares} bagian)."
                );
            }

            $participant = $lockedAnimal->participants()->create([
                'participant_name' => trim((string) $data['participant_name']),
                'on_behalf_of' => $this->trimOrNull($data['on_behalf_of'] ?? null),
                'phone' => trim((string) $data['phone']),
                'address' => trim((string) $data['address']),
                'share_count' => $shareCount,
                'payment_amount' => $data['payment_amount'] ?? null,
                'payment_status' => $data['payment_status'],
                'show_on_board' => (bool) ($data['show_on_board'] ?? true),
                'hide_address_on_board' => (bool) ($data['hide_address_on_board'] ?? false),
                'notes' => $this->trimOrNull($data['notes'] ?? null),
                'created_by' => $actor->id,
            ]);

            $this->activityLog->log(
                'qurban.participant_added',
                $lockedAnimal,
                null,
                [
                    'participant_id' => $participant->id,
                    'participant_name' => $participant->participant_name,
                    'share_count' => $participant->share_count,
                    'payment_status' => $participant->payment_status->value,
                ],
                $actor
            );

            return $participant;
        });

        $this->forgetPublicBoardCache($animal->period_id);

        return $participant;
    }

    public function updateParticipant(
        QurbanAnimal $animal,
        QurbanParticipant $participant,
        array $data,
        User $actor
    ): QurbanParticipant {
        $updated = DB::transaction(function () use ($animal, $participant, $data, $actor): QurbanParticipant {
            $lockedAnimal = QurbanAnimal::query()->lockForUpdate()->findOrFail($animal->id);
            $lockedParticipant = QurbanParticipant::query()
                ->where('qurban_animal_id', $lockedAnimal->id)
                ->lockForUpdate()
                ->findOrFail($participant->id);

            $shareCount = (int) $data['share_count'];
            $usedOthers = (int) $lockedAnimal->participants()
                ->whereKeyNot($lockedParticipant->id)
                ->sum('share_count');
            $remaining = $lockedAnimal->max_shares - $usedOthers;

            if ($shareCount > $remaining) {
                throw new DomainException(
                    "Sisa slot hewan {$lockedAnimal->animal_code} tinggal {$remaining} bagian (maksimal {$lockedAnimal->max_shares} bagian)."
                );
            }

            $oldValues = [
                'participant_id' => $lockedParticipant->id,
                'participant_name' => $lockedParticipant->participant_name,
                'share_count' => $lockedParticipant->share_count,
                'payment_status' => $lockedParticipant->payment_status->value,
                'show_on_board' => $lockedParticipant->show_on_board,
                'hide_address_on_board' => $lockedParticipant->hide_address_on_board,
            ];

            $lockedParticipant->update([
                'participant_name' => trim((string) $data['participant_name']),
                'on_behalf_of' => $this->trimOrNull($data['on_behalf_of'] ?? null),
                'phone' => trim((string) $data['phone']),
                'address' => trim((string) $data['address']),
                'share_count' => $shareCount,
                'payment_amount' => $data['payment_amount'] ?? null,
                'payment_status' => $data['payment_status'],
                'show_on_board' => (bool) ($data['show_on_board'] ?? true),
                'hide_address_on_board' => (bool) ($data['hide_address_on_board'] ?? false),
                'notes' => $this->trimOrNull($data['notes'] ?? null),
            ]);

            $this->activityLog->log(
                'qurban.participant_updated',
                $lockedAnimal,
                $oldValues,
                [
                    'participant_id' => $lockedParticipant->id,
                    'participant_name' => $lockedParticipant->participant_name,
                    'share_count' => $lockedParticipant->share_count,
                    'payment_status' => $lockedParticipant->payment_status->value,
                    'show_on_board' => $lockedParticipant->show_on_board,
                    'hide_address_on_board' => $lockedParticipant->hide_address_on_board,
                ],
                $actor
            );

            return $lockedParticipant;
        });

        $this->forgetPublicBoardCache($animal->period_id);

        return $updated;
    }

    public function deleteParticipant(QurbanAnimal $animal, QurbanParticipant $participant, User $actor): void
    {
        DB::transaction(function () use ($animal, $participant, $actor): void {
            $lockedAnimal = QurbanAnimal::query()->lockForUpdate()->findOrFail($animal->id);
            $lockedParticipant = QurbanParticipant::query()
                ->where('qurban_animal_id', $lockedAnimal->id)
                ->findOrFail($participant->id);

            $oldValues = [
                'participant_id' => $lockedParticipant->id,
                'participant_name' => $lockedParticipant->participant_name,
                'share_count' => $lockedParticipant->share_count,
            ];

            $lockedParticipant->delete();

            $this->activityLog->log(
                'qurban.participant_deleted',
                $lockedAnimal,
                $oldValues,
                null,
                $actor
            );
        });

        $this->forgetPublicBoardCache($animal->period_id);
    }

    /**
     * Pindahkan peserta (mis. kambing → slot sapi patungan yang kurang) dengan lock berurutan anti-deadlock.
     */
    public function moveParticipantToAnimal(
        QurbanAnimal $sourceAnimal,
        QurbanParticipant $participant,
        QurbanAnimal $targetAnimal,
        User $actor,
        bool $cancelEmptySource = false,
        ?string $note = null
    ): array {
        if ($sourceAnimal->id === $targetAnimal->id) {
            throw new DomainException('Hewan tujuan tidak boleh sama dengan hewan asal.');
        }

        $result = DB::transaction(function () use (
            $sourceAnimal,
            $participant,
            $targetAnimal,
            $actor,
            $cancelEmptySource,
            $note
        ): array {
            $ids = [$sourceAnimal->id, $targetAnimal->id];
            sort($ids);

            $lockedMap = QurbanAnimal::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedSource = $lockedMap->get($sourceAnimal->id);
            $lockedTarget = $lockedMap->get($targetAnimal->id);

            if (! $lockedSource || ! $lockedTarget) {
                throw new DomainException('Data hewan asal atau tujuan tidak ditemukan.');
            }

            if ($lockedSource->period_id !== $lockedTarget->period_id) {
                throw new DomainException('Hewan asal dan tujuan harus berada pada periode Idul Adha yang sama.');
            }

            if ($lockedTarget->status === QurbanAnimalStatus::Cancelled) {
                throw new DomainException("Tidak dapat memindahkan peserta ke {$lockedTarget->animal_code} karena berstatus dibatalkan.");
            }

            $lockedParticipant = QurbanParticipant::query()
                ->where('qurban_animal_id', $lockedSource->id)
                ->lockForUpdate()
                ->findOrFail($participant->id);

            $targetUsed = (int) $lockedTarget->participants()->sum('share_count');
            $targetRemaining = $lockedTarget->max_shares - $targetUsed;

            if ($lockedParticipant->share_count > $targetRemaining) {
                throw new DomainException(
                    "Sisa slot {$lockedTarget->animal_code} tinggal {$targetRemaining} bagian, tidak cukup untuk {$lockedParticipant->share_count} bagian."
                );
            }

            $moveNote = "Dialihkan dari {$lockedSource->animal_code} ({$lockedSource->animal_type->label()}) ke {$lockedTarget->animal_code} ({$lockedTarget->animal_type->label()})";
            if ($cleanNote = $this->trimOrNull($note)) {
                $moveNote .= ": {$cleanNote}";
            }

            $updatedNotes = $lockedParticipant->notes
                ? $lockedParticipant->notes."\n[".$moveNote.']'
                : '['.$moveNote.']';

            $lockedParticipant->update([
                'qurban_animal_id' => $lockedTarget->id,
                'notes' => $updatedNotes,
            ]);

            $sourceRemainingCount = $lockedSource->participants()->count();
            $sourceEmpty = $sourceRemainingCount === 0;
            $sourceCancelled = false;

            if ($sourceEmpty && $cancelEmptySource && $lockedSource->status !== QurbanAnimalStatus::Cancelled) {
                $lockedSource->update([
                    'status' => QurbanAnimalStatus::Cancelled,
                    'notes' => $lockedSource->notes
                        ? $lockedSource->notes."\n[Dibatalkan otomatis karena peserta dialihkan ke {$lockedTarget->animal_code}]"
                        : "[Dibatalkan otomatis karena peserta dialihkan ke {$lockedTarget->animal_code}]",
                ]);
                $sourceCancelled = true;
            }

            $this->activityLog->log(
                'qurban.participant_moved',
                $lockedTarget,
                [
                    'participant_id' => $lockedParticipant->id,
                    'from_animal_id' => $lockedSource->id,
                    'from_animal_code' => $lockedSource->animal_code,
                ],
                [
                    'participant_id' => $lockedParticipant->id,
                    'to_animal_id' => $lockedTarget->id,
                    'to_animal_code' => $lockedTarget->animal_code,
                    'source_cancelled' => $sourceCancelled,
                ],
                $actor
            );

            return [
                'participant' => $lockedParticipant,
                'source_animal' => $lockedSource,
                'target_animal' => $lockedTarget,
                'source_animal_empty' => $sourceEmpty,
                'source_cancelled' => $sourceCancelled,
            ];
        });

        $this->forgetPublicBoardCache($sourceAnimal->period_id);

        return $result;
    }

    /**
     * Simpan pengajuan Qurban baru (mandiri jamaah atau walk-in pengurus).
     */
    public function submitSubmission(
        Period $period,
        array $data,
        ?UploadedFile $paymentProof = null,
        ?User $actor = null
    ): QurbanSubmission {
        $isWalkIn = $actor !== null;

        if (! $isWalkIn) {
            $selfService = AppSetting::query()->where('key', 'self_service')->value('value');
            if (! (bool) data_get($selfService, 'qurban_enabled', true)) {
                throw new DomainException('Form pengajuan qurban mandiri sedang ditutup.');
            }
        }

        $variant = $this->resolveVariant($period, (string) $data['variant_key']);
        $animalType = QurbanAnimalType::from($variant['animal_kind']);
        $registrationMode = (string) ($data['registration_mode'] ?? 'patungan');

        if ($animalType !== QurbanAnimalType::Sapi) {
            $registrationMode = 'whole';
        } elseif (! in_array($registrationMode, ['patungan', 'whole'], true)) {
            throw new InvalidArgumentException('Mode pendaftaran hewan tidak valid.');
        }

        $sameAddress = (bool) ($data['same_address'] ?? true);
        $primaryAddress = trim((string) $data['primary_address']);
        $normalizedItems = $this->normalizeSubmissionItems(
            $data['items'] ?? [],
            $sameAddress,
            $primaryAddress,
            $animalType,
            (int) $variant['max_shares']
        );

        $totalShares = (int) array_sum(array_column($normalizedItems, 'share_count'));
        if ($totalShares > (int) $variant['max_shares']) {
            throw new DomainException(
                "Jumlah bagian ({$totalShares}) melebihi kapasitas maksimal varian {$variant['name']} ({$variant['max_shares']} bagian)."
            );
        }

        $paymentSettings = $this->getPaymentSettings();
        $paymentPlan = (string) ($data['payment_plan'] ?? 'dp');

        if ($paymentPlan === 'on_site') {
            if (! $isWalkIn && ! $paymentSettings['allow_on_site_payment']) {
                throw new DomainException('Opsi bayar di tempat saat ini sedang dinonaktifkan panitia.');
            }
            $paymentMethod = 'on_site';
        } else {
            $paymentMethod = ($data['payment_method'] ?? 'transfer') === 'on_site' ? 'on_site' : 'transfer';
        }

        $estimatedTotal = $this->calculateEstimatedTotal($variant, $registrationMode, $totalShares);
        $declaredAmount = $this->nullableInt($data['declared_payment_amount'] ?? null);

        if ($paymentPlan === 'on_site') {
            $declaredAmount = null;
        } elseif ($paymentPlan === 'dp') {
            $dpMultiplier = ($registrationMode === 'whole' && $animalType === QurbanAnimalType::Sapi)
                ? (int) $variant['max_shares']
                : $totalShares;
            $unitMinDp = max(0, (int) ($variant['effective_min_dp'] ?? 0));
            $minDp = $unitMinDp * $dpMultiplier;

            if (! $isWalkIn && $paymentProof === null) {
                throw new DomainException('Bukti pembayaran DP wajib diunggah.');
            }

            if ($declaredAmount === null || $declaredAmount <= 0) {
                throw new DomainException('Nominal DP wajib diisi.');
            }

            if (! $isWalkIn && $minDp > 0 && $declaredAmount < $minDp) {
                $formatted = 'Rp'.number_format($minDp, 0, ',', '.');
                $unitLabel = $animalType === QurbanAnimalType::Sapi && $registrationMode === 'whole'
                    ? ($dpMultiplier > 1
                        ? "1 ekor utuh {$variant['name']} ({$dpMultiplier} bagian)"
                        : "1 ekor utuh {$variant['name']}")
                    : ($animalType === QurbanAnimalType::Sapi
                        ? "{$totalShares} bagian {$variant['name']}"
                        : "{$totalShares} ekor {$variant['name']}");

                throw new DomainException("Nominal DP minimal untuk {$unitLabel} adalah {$formatted}.");
            }
        } elseif ($paymentPlan === 'full') {
            if (! $isWalkIn && $paymentMethod === 'transfer' && $paymentProof === null) {
                throw new DomainException('Bukti pembayaran lunas wajib diunggah.');
            }

            if ($declaredAmount === null || $declaredAmount <= 0) {
                $declaredAmount = $estimatedTotal;
            }

            if (! $isWalkIn && $estimatedTotal !== null && $declaredAmount !== null && $declaredAmount < $estimatedTotal) {
                $formatted = 'Rp'.number_format($estimatedTotal, 0, ',', '.');
                throw new DomainException("Untuk pembayaran lunas, nominal minimal adalah {$formatted}. Jika baru membayar sebagian, pilih skema DP.");
            }
        }

        $targetAnimalId = $this->nullableInt($data['target_animal_id'] ?? null);
        if ($targetAnimalId !== null && $registrationMode === 'patungan') {
            $targetAnimal = QurbanAnimal::query()
                ->where('period_id', $period->id)
                ->where('animal_type', QurbanAnimalType::Sapi->value)
                ->whereNotIn('status', [
                    QurbanAnimalStatus::Cancelled->value,
                    QurbanAnimalStatus::Slaughtered->value,
                    QurbanAnimalStatus::Distributed->value,
                ])
                ->withSum('participants', 'share_count')
                ->find($targetAnimalId);

            if (! $targetAnimal) {
                throw new DomainException('Hewan sapi patungan yang dipilih tidak tersedia.');
            }

            $remaining = $targetAnimal->max_shares - (int) ($targetAnimal->participants_sum_share_count ?? 0);
            if ($totalShares > $remaining) {
                throw new DomainException("Sisa slot {$targetAnimal->animal_code} tinggal {$remaining} bagian.");
            }
        } elseif ($registrationMode === 'whole') {
            $targetAnimalId = null;
        }

        $proofPath = $paymentProof?->store('qurban-proofs', 'local');

        try {
            $submission = DB::transaction(function () use (
                $period,
                $variant,
                $animalType,
                $registrationMode,
                $targetAnimalId,
                $data,
                $sameAddress,
                $primaryAddress,
                $normalizedItems,
                $totalShares,
                $estimatedTotal,
                $paymentMethod,
                $paymentPlan,
                $declaredAmount,
                $proofPath,
                $actor,
                $isWalkIn
            ): QurbanSubmission {
                $submission = QurbanSubmission::create([
                    'period_id' => $period->id,
                    'reference_code' => null,
                    'receipt_code' => null,
                    'variant_key' => $variant['key'],
                    'variant_name' => $variant['name'],
                    'animal_type' => $animalType,
                    'registration_mode' => $registrationMode,
                    'target_animal_id' => $targetAnimalId,
                    'contact_name' => trim((string) $data['contact_name']),
                    'contact_phone' => trim((string) $data['contact_phone']),
                    'same_address' => $sameAddress,
                    'primary_address' => $primaryAddress,
                    'items' => $normalizedItems,
                    'share_count' => $totalShares,
                    'estimated_total_amount' => $estimatedTotal,
                    'payment_method' => $paymentMethod,
                    'payment_plan' => $paymentPlan,
                    'declared_payment_amount' => $declaredAmount,
                    'payment_proof_path' => $proofPath,
                    'status' => VerificationStatus::Pending,
                    'source' => $isWalkIn ? SubmissionSource::WalkIn : SubmissionSource::SelfService,
                    'reject_reason' => null,
                    'notes' => $this->trimOrNull($data['notes'] ?? null),
                    'created_by' => $actor?->id,
                ]);

                $refCode = 'QRB-REF-'.str_pad((string) $submission->id, 4, '0', STR_PAD_LEFT);
                $submission->update(['reference_code' => $refCode]);

                $this->activityLog->log(
                    $isWalkIn ? 'qurban.submission_walk_in_created' : 'qurban.submission_created',
                    $submission,
                    null,
                    [
                        'reference_code' => $refCode,
                        'variant_key' => $variant['key'],
                        'animal_type' => $animalType->value,
                        'registration_mode' => $registrationMode,
                        'share_count' => $totalShares,
                        'payment_plan' => $paymentPlan,
                        'has_payment_proof' => $submission->hasPaymentProof(),
                    ],
                    $actor
                );

                return $submission;
            });
        } catch (Throwable $e) {
            if (is_string($proofPath) && $proofPath !== '') {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }

        if ($isWalkIn && ! empty($data['auto_verify'])) {
            $verified = $this->verifySubmission($submission, $actor, [
                'allocation_mode' => $data['allocation_mode'] ?? 'auto',
                'target_animal_id' => $targetAnimalId,
                'payment_status' => $data['payment_status'] ?? null,
                'animal_label' => $data['animal_label'] ?? null,
                'slaughter_date' => $data['slaughter_date'] ?? null,
            ]);

            return $verified;
        }

        return $submission;
    }

    /**
     * Verifikasi pengajuan & alokasikan peserta ke sapi patungan yang kurang atau buat hewan baru.
     */
    public function verifySubmission(QurbanSubmission $submission, User $actor, array $options = []): QurbanSubmission
    {
        $verified = DB::transaction(function () use ($submission, $actor, $options): QurbanSubmission {
            $locked = QurbanSubmission::query()
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya pengajuan berstatus menunggu yang dapat diverifikasi.');
            }

            $period = Period::query()->lockForUpdate()->findOrFail($locked->period_id);
            $variant = $this->resolveVariantSafe($period, $locked->variant_key, $locked->variant_name, $locked->animal_type);
            $allocationMode = (string) ($options['allocation_mode'] ?? 'auto');
            $requestedTargetId = $this->nullableInt($options['target_animal_id'] ?? $locked->target_animal_id);

            $animal = $this->resolveOrCreateTargetAnimal(
                $period,
                $locked,
                $variant,
                $allocationMode,
                $requestedTargetId,
                $options,
                $actor
            );

            $declaredPayment = array_key_exists('declared_payment_amount', $options) && $options['declared_payment_amount'] !== null && $options['declared_payment_amount'] !== ''
                ? max(0, (int) $options['declared_payment_amount'])
                : $locked->declared_payment_amount;

            $paymentStatus = $this->resolvePaymentStatus(
                $options['payment_status'] ?? null,
                $locked->payment_plan
            );

            $items = is_array($locked->items) ? $locked->items : [];
            $itemCount = count($items);
            if ($itemCount === 0) {
                throw new DomainException('Daftar shohibul qurban pada pengajuan ini kosong.');
            }

            $totalShares = max(1, (int) $locked->share_count);
            $remainingPayment = $declaredPayment !== null ? $declaredPayment : 0;

            foreach ($items as $idx => $item) {
                $itemShare = max(1, (int) ($item['share_count'] ?? 1));
                $allocatedPayment = null;

                if ($declaredPayment !== null && $declaredPayment > 0) {
                    if ($idx === $itemCount - 1) {
                        $allocatedPayment = max(0, $remainingPayment);
                    } else {
                        $allocatedPayment = (int) floor(($declaredPayment * $itemShare) / $totalShares);
                        $remainingPayment -= $allocatedPayment;
                    }
                }

                $address = $locked->same_address
                    ? $locked->primary_address
                    : (trim((string) ($item['address'] ?? '')) ?: $locked->primary_address);

                $animal->participants()->create([
                    'qurban_submission_id' => $locked->id,
                    'participant_name' => trim((string) ($item['participant_name'] ?? '')),
                    'on_behalf_of' => $this->trimOrNull($item['on_behalf_of'] ?? null),
                    'phone' => $locked->contact_phone,
                    'address' => $address,
                    'share_count' => $itemShare,
                    'payment_amount' => $allocatedPayment,
                    'payment_status' => $paymentStatus,
                    'show_on_board' => (bool) ($item['show_on_board'] ?? true),
                    'hide_address_on_board' => (bool) ($item['hide_address_on_board'] ?? false),
                    'notes' => $locked->notes,
                    'created_by' => $actor->id,
                ]);
            }

            // Jika seluruh slot penuh dan semua peserta sudah lunas, naikkan status hewan dari registered → paid.
            if ($animal->status === QurbanAnimalStatus::Registered) {
                $usedNow = (int) $animal->participants()->sum('share_count');
                $hasUnpaid = $animal->participants()
                    ->where('payment_status', '!=', QurbanPaymentStatus::Paid->value)
                    ->exists();

                if ($usedNow >= $animal->max_shares && ! $hasUnpaid) {
                    $animal->update(['status' => QurbanAnimalStatus::Paid]);
                }
            }

            $receiptCode = $this->generateReceiptCode($period);

            $locked->update([
                'status' => VerificationStatus::Verified,
                'receipt_code' => $receiptCode,
                'target_animal_id' => $animal->id,
                'declared_payment_amount' => $declaredPayment,
                'reject_reason' => null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'qurban.submission_verified',
                $locked,
                ['status' => VerificationStatus::Pending->value],
                [
                    'status' => VerificationStatus::Verified->value,
                    'receipt_code' => $receiptCode,
                    'target_animal_id' => $animal->id,
                    'target_animal_code' => $animal->animal_code,
                    'allocation_mode' => $allocationMode,
                    'payment_status' => $paymentStatus->value,
                ],
                $actor
            );

            return $locked->load('targetAnimal');
        });

        $this->forgetPublicBoardCache($verified->period_id);

        return $verified;
    }

    public function rejectSubmission(QurbanSubmission $submission, User $actor, string $reason): QurbanSubmission
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($submission, $actor, $cleanReason): QurbanSubmission {
            $locked = QurbanSubmission::query()
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new DomainException('Hanya pengajuan berstatus menunggu yang dapat ditolak.');
            }

            $locked->update([
                'status' => VerificationStatus::Rejected,
                'reject_reason' => $cleanReason,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->activityLog->log(
                'qurban.submission_rejected',
                $locked,
                ['status' => VerificationStatus::Pending->value],
                [
                    'status' => VerificationStatus::Rejected->value,
                    'reject_reason' => $cleanReason,
                ],
                $actor
            );

            return $locked;
        });
    }

    public function deleteSubmission(QurbanSubmission $submission, User $actor): void
    {
        DB::transaction(function () use ($submission, $actor): void {
            $locked = QurbanSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            $oldValues = [
                'reference_code' => $locked->reference_code,
                'status' => $locked->status->value,
            ];

            $locked->delete();

            $this->activityLog->log(
                'qurban.submission_deleted',
                $locked,
                $oldValues,
                ['deleted_at' => $locked->deleted_at?->toIso8601String()],
                $actor
            );
        });
    }

    public function buildPeriodSummary(int $periodId): array
    {
        $animals = QurbanAnimal::query()
            ->where('period_id', $periodId)
            ->where('status', '!=', QurbanAnimalStatus::Cancelled->value)
            ->withSum('participants', 'share_count')
            ->withCount('participants')
            ->get();

        $byType = [];
        foreach (QurbanAnimalType::cases() as $type) {
            $filtered = $animals->where('animal_type', $type);
            $byType[$type->value] = [
                'label' => $type->label(),
                'count' => $filtered->count(),
                'slots_capacity' => (int) $filtered->sum('max_shares'),
                'slots_filled' => (int) $filtered->sum(fn ($a) => (int) ($a->participants_sum_share_count ?? 0)),
            ];
        }

        $byStatus = [];
        foreach (QurbanAnimalStatus::cases() as $status) {
            if ($status === QurbanAnimalStatus::Cancelled) {
                continue;
            }
            $byStatus[$status->value] = [
                'label' => $status->label(),
                'count' => $animals->where('status', $status)->count(),
            ];
        }

        $slaughteredCount = $animals->filter(
            fn ($a) => in_array($a->status, [QurbanAnimalStatus::Slaughtered, QurbanAnimalStatus::Distributed], true)
        )->count();

        $incompleteCowsCount = $animals
            ->where('animal_type', QurbanAnimalType::Sapi)
            ->filter(fn ($a) => ! in_array($a->status, [QurbanAnimalStatus::Slaughtered, QurbanAnimalStatus::Distributed], true))
            ->filter(fn ($a) => (int) ($a->participants_sum_share_count ?? 0) < $a->max_shares)
            ->count();

        return [
            'total_animals' => $animals->count(),
            'total_slots_capacity' => (int) $animals->sum('max_shares'),
            'total_slots_filled' => (int) $animals->sum(fn ($a) => (int) ($a->participants_sum_share_count ?? 0)),
            'total_participants' => (int) $animals->sum('participants_count'),
            'slaughtered_count' => $slaughteredCount,
            'distributed_count' => $animals->where('status', QurbanAnimalStatus::Distributed)->count(),
            'incomplete_cows_count' => $incompleteCowsCount,
            'by_type' => $byType,
            'by_status' => $byStatus,
        ];
    }

    private function buildPublicBoardSummary(Period $period): array
    {
        $summary = $this->buildPeriodSummary($period->id);

        $recentAnimals = QurbanAnimal::query()
            ->where('period_id', $period->id)
            ->where('status', '!=', QurbanAnimalStatus::Cancelled->value)
            ->with([
                'participants:id,qurban_animal_id,participant_name,on_behalf_of,address,share_count,show_on_board,hide_address_on_board',
            ])
            ->orderBy('animal_type')
            ->orderBy('animal_code')
            ->limit(12)
            ->get();

        return [
            'period' => [
                'id' => $period->id,
                'name' => $period->name,
                'type' => $period->type->value,
            ],
            ...$summary,
            'animals' => $recentAnimals
                ->map(fn (QurbanAnimal $a): array => $this->formatPublicAnimal($a))
                ->values()
                ->all(),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function resolveOrCreateTargetAnimal(
        Period $period,
        QurbanSubmission $submission,
        array $variant,
        string $allocationMode,
        ?int $requestedTargetId,
        array $options,
        User $actor
    ): QurbanAnimal {
        $type = $submission->animal_type;
        $needed = (int) $submission->share_count;
        $maxShares = (int) $variant['max_shares'];
        $isWhole = $submission->registration_mode === 'whole' || $type !== QurbanAnimalType::Sapi;

        // 1. Paksa hewan lama yang dipilih admin
        if ($allocationMode === 'existing') {
            if ($requestedTargetId === null) {
                throw new DomainException('Pilih hewan qurban tujuan terlebih dahulu.');
            }

            $existing = QurbanAnimal::query()
                ->where('period_id', $period->id)
                ->lockForUpdate()
                ->find($requestedTargetId);

            if (! $existing || $existing->status === QurbanAnimalStatus::Cancelled) {
                throw new DomainException('Hewan tujuan tidak ditemukan atau sudah dibatalkan.');
            }

            if ($existing->animal_type !== $type) {
                throw new DomainException('Jenis hewan tujuan tidak sesuai dengan pengajuan.');
            }

            $used = (int) $existing->participants()->sum('share_count');
            $remaining = $existing->max_shares - $used;
            if ($needed > $remaining) {
                throw new DomainException("Sisa slot {$existing->animal_code} tinggal {$remaining} bagian.");
            }

            return $existing;
        }

        // 2. Mode otomatis pintar untuk patungan sapi
        if ($allocationMode === 'auto' && ! $isWhole && $needed < $maxShares) {
            if ($requestedTargetId !== null) {
                $preferred = QurbanAnimal::query()
                    ->where('period_id', $period->id)
                    ->where('animal_type', $type->value)
                    ->whereNotIn('status', [
                        QurbanAnimalStatus::Cancelled->value,
                        QurbanAnimalStatus::Slaughtered->value,
                        QurbanAnimalStatus::Distributed->value,
                    ])
                    ->lockForUpdate()
                    ->find($requestedTargetId);

                if ($preferred) {
                    $used = (int) $preferred->participants()->sum('share_count');
                    if (($preferred->max_shares - $used) >= $needed) {
                        return $preferred;
                    }
                }
            }

            $candidates = QurbanAnimal::query()
                ->where('period_id', $period->id)
                ->where('animal_type', $type->value)
                ->whereNotIn('status', [
                    QurbanAnimalStatus::Cancelled->value,
                    QurbanAnimalStatus::Slaughtered->value,
                    QurbanAnimalStatus::Distributed->value,
                ])
                ->lockForUpdate()
                ->get();

            $bestFit = $candidates
                ->map(function (QurbanAnimal $cow) use ($submission): array {
                    $used = (int) $cow->participants()->sum('share_count');
                    $remaining = $cow->max_shares - $used;

                    return [
                        'cow' => $cow,
                        'remaining' => $remaining,
                        'variant_match' => $cow->variant_key === $submission->variant_key ? 0 : 1,
                    ];
                })
                ->filter(fn (array $row): bool => $row['remaining'] >= $needed)
                ->sortBy([
                    ['variant_match', 'asc'],
                    ['remaining', 'asc'],
                    [fn (array $row): int => $row['cow']->id, 'asc'],
                ])
                ->first();

            if ($bestFit !== null) {
                return $bestFit['cow'];
            }
        }

        // 3. Buat hewan baru (karena mode 'new', 'whole'/7 nama sekaligus, atau belum ada sapi yang muat)
        $newCode = $this->generateAnimalCode($period->id, $type);
        $label = $this->trimOrNull($options['animal_label'] ?? null)
            ?? ($isWhole ? "{$variant['name']} ({$submission->contact_name})" : $variant['name']);

        $animal = QurbanAnimal::create([
            'period_id' => $period->id,
            'animal_code' => $newCode,
            'animal_type' => $type,
            'variant_key' => $variant['key'],
            'variant_name' => $variant['name'],
            'max_shares' => $maxShares,
            'label' => $label,
            'price_amount' => $variant['whole_price'],
            'slaughter_date' => $this->trimOrNull($options['slaughter_date'] ?? null),
            'status' => QurbanAnimalStatus::Registered,
            'notes' => "Dibuat otomatis dari pengajuan {$submission->reference_code}",
            'created_by' => $actor->id,
        ]);

        $this->activityLog->log(
            'qurban.animal_created',
            $animal,
            null,
            [
                'period_id' => $animal->period_id,
                'animal_code' => $animal->animal_code,
                'animal_type' => $animal->animal_type->value,
                'variant_key' => $animal->variant_key,
                'from_submission' => $submission->reference_code,
            ],
            $actor
        );

        return $animal;
    }

    private function normalizeSubmissionItems(
        array $items,
        bool $sameAddress,
        string $primaryAddress,
        QurbanAnimalType $animalType,
        int $maxShares
    ): array {
        if ($items === []) {
            throw new InvalidArgumentException('Minimal isi 1 nama shohibul qurban.');
        }

        $normalized = [];
        foreach (array_values($items) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['participant_name'] ?? ''));
            if ($name === '') {
                throw new InvalidArgumentException('Nama shohibul qurban wajib diisi.');
            }

            $itemAddress = $sameAddress
                ? $primaryAddress
                : trim((string) ($row['address'] ?? ''));

            if (! $sameAddress && $itemAddress === '') {
                throw new InvalidArgumentException("Alamat untuk peserta {$name} wajib diisi.");
            }

            $shareCount = $animalType === QurbanAnimalType::Sapi
                ? max(1, min($maxShares, (int) ($row['share_count'] ?? 1)))
                : 1;

            $normalized[] = [
                'participant_name' => $name,
                'on_behalf_of' => $this->trimOrNull($row['on_behalf_of'] ?? null),
                'address' => $sameAddress ? null : $itemAddress,
                'share_count' => $shareCount,
                'show_on_board' => array_key_exists('show_on_board', $row) ? (bool) $row['show_on_board'] : true,
                'hide_address_on_board' => array_key_exists('hide_address_on_board', $row) ? (bool) $row['hide_address_on_board'] : false,
            ];
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('Minimal isi 1 nama shohibul qurban.');
        }

        if ($animalType !== QurbanAnimalType::Sapi && count($normalized) > 1) {
            throw new DomainException('Pengajuan kambing atau domba hanya untuk 1 nama/ekor per pengajuan.');
        }

        return $normalized;
    }

    private function buildVariantPayload(
        string $key,
        string $name,
        string $animalKind,
        int $maxShares,
        ?int $wholePrice,
        ?int $sharePrice,
        bool $isStandard,
        ?int $minDp = null,
        ?int $fallbackMinDp = null
    ): array {
        $effectiveSharePrice = $sharePrice;
        if ($maxShares > 1 && ($effectiveSharePrice === null || $effectiveSharePrice <= 0) && $wholePrice !== null && $wholePrice > 0) {
            $effectiveSharePrice = (int) round($wholePrice / $maxShares);
        } elseif ($maxShares === 1) {
            $effectiveSharePrice = $wholePrice;
        }

        $effectiveMinDp = $minDp !== null
            ? max(0, $minDp)
            : max(0, $fallbackMinDp ?? 0);

        if (
            $minDp === null
            && $effectiveSharePrice !== null
            && $effectiveSharePrice > 0
            && $effectiveMinDp > $effectiveSharePrice
        ) {
            $effectiveMinDp = $effectiveSharePrice;
        }

        $type = QurbanAnimalType::from($animalKind);

        return [
            'key' => $key,
            'name' => $name,
            'animal_kind' => $animalKind,
            'animal_kind_label' => $type->label(),
            'max_shares' => $maxShares,
            'whole_price' => $wholePrice,
            'share_price' => $maxShares > 1 ? $sharePrice : null,
            'effective_share_price' => $effectiveSharePrice,
            'min_dp' => $minDp !== null ? max(0, $minDp) : null,
            'effective_min_dp' => $effectiveMinDp,
            'is_standard' => $isStandard,
        ];
    }

    private function resolveVariantSafe(
        Period $period,
        string $variantKey,
        string $fallbackName,
        QurbanAnimalType $fallbackType
    ): array {
        try {
            return $this->resolveVariant($period, $variantKey);
        } catch (DomainException) {
            return $this->buildVariantPayload(
                key: $variantKey,
                name: $fallbackName !== '' ? $fallbackName : $fallbackType->label(),
                animalKind: $fallbackType->value,
                maxShares: $fallbackType->defaultMaxShares(),
                wholePrice: null,
                sharePrice: null,
                isStandard: false,
                minDp: null,
                fallbackMinDp: null,
            );
        }
    }

    private function calculateEstimatedTotal(array $variant, string $registrationMode, int $totalShares): ?int
    {
        if ($registrationMode === 'whole') {
            return $variant['whole_price'];
        }

        if ($variant['effective_share_price'] === null) {
            return null;
        }

        return (int) $variant['effective_share_price'] * $totalShares;
    }

    private function resolvePaymentStatus(?string $override, string $paymentPlan): QurbanPaymentStatus
    {
        if (is_string($override) && $override !== '') {
            $parsed = QurbanPaymentStatus::tryFrom($override);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return match ($paymentPlan) {
            'full' => QurbanPaymentStatus::Paid,
            'dp' => QurbanPaymentStatus::Partial,
            default => QurbanPaymentStatus::Unpaid,
        };
    }

    private function buildIncompleteCowsWaMessage(array $cows, array $orgProfile): string
    {
        if ($cows === []) {
            return '';
        }

        $mosque = $orgProfile['mosque_name'] ?? 'Masjid Ar-Ridlo';
        $lines = [
            "Assalamu'alaikum warahmatullahi wabarakatuh.",
            "Informasi slot Qurban Patungan Sapi *{$mosque}* yang masih terbuka:",
            '',
        ];

        foreach ($cows as $cow) {
            $variant = $cow['variant_name'] ?? 'Sapi';
            $labelPart = ! empty($cow['label']) ? " ({$cow['label']})" : '';
            $lines[] = "• {$cow['animal_code']} – {$variant}{$labelPart}: terisi {$cow['shares_used']}/{$cow['max_shares']} (kurang *{$cow['remaining_slots']} slot*)";
        }

        $lines[] = '';
        $lines[] = 'Bagi Bapak/Ibu/Jamaah yang berkenan bergabung melengkapi patungan (atau beralih dari kambing ke slot sapi), silakan hubungi panitia atau daftar melalui halaman layanan Qurban kami. Jazakumullahu khairan.';

        return implode("\n", $lines);
    }

    private function generateAnimalCode(int $periodId, QurbanAnimalType $type): string
    {
        $prefix = $type->codePrefix();
        $existingCodes = QurbanAnimal::withTrashed()
            ->where('period_id', $periodId)
            ->where('animal_code', 'like', "{$prefix}-%")
            ->lockForUpdate()
            ->pluck('animal_code');

        $maxSeq = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $code, $matches) === 1) {
                $seq = (int) $matches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        return sprintf('%s-%03d', $prefix, $maxSeq + 1);
    }

    private function generateReceiptCode(Period $period): string
    {
        $year = $period->start_date?->year
            ?? (preg_match('/\b(20\d{2})\b/', $period->name, $matches) ? (int) $matches[1] : (int) now()->year);

        $prefix = "QRB-{$year}-";

        $maxSequence = QurbanSubmission::withTrashed()
            ->whereNotNull('receipt_code')
            ->where('receipt_code', 'like', $prefix.'%')
            ->pluck('receipt_code')
            ->map(fn (string $code): int => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function trimOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}