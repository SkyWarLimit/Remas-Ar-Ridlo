<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Letter;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LetterNumberService
{
    private const DEFAULT_TEMPLATE = '{seq}/{type}/RM-AR/{month_roman}/{year}';

    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function previewNextNumber(string $letterType, ?CarbonInterface $date = null): array
    {
        $type = $this->normalizeType($letterType);
        $targetDate = $date ?? now();
        $year = (int) $targetDate->year;
        $month = (int) $targetDate->month;

        $config = $this->readFormatConfig();
        $nextSeq = $this->resolveNextSequence($year, $type, $config['reset_scope']);

        return [
            'year' => $year,
            'sequence_no' => $nextSeq,
            'letter_type' => $type,
            'letter_number' => $this->formatNumber($config['template'], $nextSeq, $type, $month, $year),
        ];
    }

    public function createLetter(array $data, User $actor, ?CarbonInterface $date = null): Letter
    {
        $type = $this->normalizeType((string) $data['letter_type']);
        $targetDate = $date ?? now();
        $year = (int) $targetDate->year;
        $month = (int) $targetDate->month;

        return DB::transaction(function () use ($data, $actor, $type, $year, $month): Letter {
            $setting = AppSetting::query()->firstOrCreate(
                ['key' => 'letter_format'],
                [
                    'value' => [
                        'template' => self::DEFAULT_TEMPLATE,
                        'reset_scope' => 'year',
                    ],
                    'description' => 'Format penomoran surat otomatis.',
                    'updated_by' => $actor->id,
                ]
            );

            $lockedSetting = AppSetting::query()
                ->whereKey($setting->id)
                ->lockForUpdate()
                ->firstOrFail();

            $config = $this->extractConfig($lockedSetting->value);
            $nextSeq = $this->resolveNextSequence($year, $type, $config['reset_scope']);
            $letterNumber = $this->formatNumber($config['template'], $nextSeq, $type, $month, $year);

            $letter = Letter::create([
                'period_id' => $data['period_id'] ?? null,
                'year' => $year,
                'sequence_no' => $nextSeq,
                'letter_number' => $letterNumber,
                'letter_type' => $type,
                'recipient' => trim((string) $data['recipient']),
                'subject' => trim((string) $data['subject']),
                'payload' => $data['payload'] ?? null,
                'file_path' => $data['file_path'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->activityLog->log(
                'letter.created',
                $letter,
                null,
                [
                    'letter_number' => $letter->letter_number,
                    'letter_type' => $letter->letter_type,
                    'recipient' => $letter->recipient,
                    'subject' => $letter->subject,
                ],
                $actor
            );

            return $letter;
        });
    }

    /**
     * Hanya memperbarui isi surat; year, sequence_no, letter_type, dan letter_number tetap dikunci.
     */
    public function updateLetter(Letter $letter, array $data, User $actor): Letter
    {
        return DB::transaction(function () use ($letter, $data, $actor): Letter {
            $locked = Letter::query()
                ->whereKey($letter->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'recipient' => $locked->recipient,
                'subject' => $locked->subject,
                'file_path' => $locked->file_path,
            ];

            $locked->update([
                'period_id' => array_key_exists('period_id', $data) ? $data['period_id'] : $locked->period_id,
                'recipient' => array_key_exists('recipient', $data)
                    ? trim((string) $data['recipient'])
                    : $locked->recipient,
                'subject' => array_key_exists('subject', $data)
                    ? trim((string) $data['subject'])
                    : $locked->subject,
                'payload' => array_key_exists('payload', $data) ? $data['payload'] : $locked->payload,
                'file_path' => array_key_exists('file_path', $data) ? $data['file_path'] : $locked->file_path,
            ]);

            $this->activityLog->log(
                'letter.updated',
                $locked,
                $oldValues,
                [
                    'recipient' => $locked->recipient,
                    'subject' => $locked->subject,
                    'file_path' => $locked->file_path,
                ],
                $actor
            );

            return $locked;
        });
    }

    public function deleteLetter(Letter $letter, User $actor): void
    {
        DB::transaction(function () use ($letter, $actor): void {
            $oldValues = [
                'letter_number' => $letter->letter_number,
                'recipient' => $letter->recipient,
                'subject' => $letter->subject,
            ];

            $letter->delete();

            $this->activityLog->log('letter.deleted', $letter, $oldValues, null, $actor);
        });
    }

    private function resolveNextSequence(int $year, string $type, string $resetScope): int
    {
        $query = Letter::query()->where('year', $year);

        if ($resetScope === 'year_type') {
            $query->where('letter_type', $type);
        }

        return ((int) ($query->max('sequence_no') ?? 0)) + 1;
    }

    private function readFormatConfig(): array
    {
        $value = AppSetting::query()->where('key', 'letter_format')->value('value');

        return $this->extractConfig(is_array($value) ? $value : null);
    }

    private function extractConfig(?array $value): array
    {
        return [
            'template' => (string) ($value['template'] ?? self::DEFAULT_TEMPLATE),
            'reset_scope' => (string) ($value['reset_scope'] ?? 'year'),
        ];
    }

    private function formatNumber(string $template, int $sequenceNo, string $type, int $month, int $year): string
    {
        return strtr($template, [
            '{seq}' => str_pad((string) $sequenceNo, 3, '0', STR_PAD_LEFT),
            '{type}' => $type,
            '{month_roman}' => self::ROMAN_MONTHS[$month] ?? (string) $month,
            '{year}' => (string) $year,
        ]);
    }

    private function normalizeType(string $letterType): string
    {
        $normalized = strtoupper(trim($letterType));
        if ($normalized === '') {
            throw new InvalidArgumentException('Jenis surat wajib diisi.');
        }

        return $normalized;
    }
}