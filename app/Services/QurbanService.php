<?php

namespace App\Services;

use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanParticipant;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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
            'label' => $animal->label,
            'max_shares' => $animal->max_shares,
            'shares_used' => $sharesUsed,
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

    public function createAnimal(array $data, User $actor): QurbanAnimal
    {
        $animal = DB::transaction(function () use ($data, $actor): QurbanAnimal {
            $periodId = (int) $data['period_id'];
            $type = QurbanAnimalType::from($data['animal_type']);
            $code = isset($data['animal_code']) && trim((string) $data['animal_code']) !== ''
                ? mb_strtoupper(trim((string) $data['animal_code']))
                : $this->generateAnimalCode($periodId, $type);

            $animal = QurbanAnimal::create([
                'period_id' => $periodId,
                'animal_code' => $code,
                'animal_type' => $type,
                'max_shares' => $type->defaultMaxShares(),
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
            $newMaxShares = $newType->defaultMaxShares();
            $currentShares = (int) $locked->participants()->sum('share_count');

            if ($currentShares > $newMaxShares) {
                throw new DomainException(
                    "Tidak dapat mengubah jenis hewan ke {$newType->label()} karena sudah terisi {$currentShares} bagian (maksimal {$newMaxShares})."
                );
            }

            $oldValues = [
                'animal_code' => $locked->animal_code,
                'animal_type' => $locked->animal_type->value,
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

        return [
            'total_animals' => $animals->count(),
            'total_slots_capacity' => (int) $animals->sum('max_shares'),
            'total_slots_filled' => (int) $animals->sum(fn ($a) => (int) ($a->participants_sum_share_count ?? 0)),
            'total_participants' => (int) $animals->sum('participants_count'),
            'slaughtered_count' => $slaughteredCount,
            'distributed_count' => $animals->where('status', QurbanAnimalStatus::Distributed)->count(),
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

    private function trimOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}