<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMedium;
use App\Enums\PeriodType;
use App\Enums\QurbanAnimalType;
use App\Enums\VerificationStatus;
use App\Enums\ZakatCategory;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanParticipant;
use App\Models\TakjilDonation;
use App\Models\ZakatTransaction;
use App\Services\QurbanService;
use App\Services\ZakatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ZakatService $zakatService,
        private readonly QurbanService $qurbanService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ZakatTransaction::class);

        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $canAccessArchive = AppSettingController::canUserAccessArchive($request->user());
        $canViewQurban = $request->user()->can('viewAny', QurbanAnimal::class);
        [$selectedPeriodId, $selectedPeriod] = $this->resolveAuthorizedPeriod($request, $activePeriod, $canAccessArchive);

        $status = $request->string('status')->trim()->toString() ?: 'verified';
        $allowedStatuses = ['all', 'verified', 'pending', 'rejected'];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'verified';
        }

        $periods = $canAccessArchive
            ? Period::query()->orderByDesc('id')->get(['id', 'name', 'type', 'is_active'])
            : ($activePeriod ? collect([$activePeriod->only(['id', 'name', 'type', 'is_active'])]) : collect());

        $txQuery = ZakatTransaction::query()
            ->with(['items', 'verifier:id,name']);

        if ($selectedPeriodId) {
            $txQuery->where('period_id', $selectedPeriodId);
        } else {
            $txQuery->whereRaw('1 = 0');
        }

        $rows = $txQuery
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('verified_at')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ZakatTransaction $tx): array => $this->mapLedgerRow($tx));

        $takjilSummary = $selectedPeriod ? [
            'verified_count' => TakjilDonation::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', VerificationStatus::Verified)
                ->count(),
            'pending_count' => TakjilDonation::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', VerificationStatus::Pending)
                ->count(),
            'verified_portions' => (int) TakjilDonation::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', VerificationStatus::Verified)
                ->sum('portion_count'),
        ] : null;

        $qurbanSummary = null;
        $qurbanRows = null;

        if ($selectedPeriod && $canViewQurban && $selectedPeriod->type === PeriodType::IdulAdha) {
            $qurbanSummary = $this->qurbanService->buildPeriodSummary($selectedPeriod->id);

            $qurbanAnimals = QurbanAnimal::query()
                ->where('period_id', $selectedPeriod->id)
                ->with(['participants.submission:id,reference_code,receipt_code'])
                ->orderBy('animal_type')
                ->orderBy('animal_code')
                ->get();

            $qurbanRows = $qurbanAnimals->map(function (QurbanAnimal $animal): array {
                $totalCollected = (int) $animal->participants->sum(fn (QurbanParticipant $p): int => (int) ($p->payment_amount ?? 0));
                $sharesUsed = (int) $animal->participants->sum('share_count');

                return [
                    'id' => $animal->id,
                    'animal_code' => $animal->animal_code,
                    'animal_type' => $animal->animal_type->value,
                    'animal_type_label' => $animal->animal_type->label(),
                    'variant_name' => $animal->variant_name,
                    'label' => $animal->label,
                    'status' => $animal->status->value,
                    'status_label' => $animal->status->label(),
                    'max_shares' => $animal->max_shares,
                    'shares_used' => $sharesUsed,
                    'price_amount' => $animal->price_amount,
                    'total_collected' => $totalCollected,
                    'slaughter_date' => $animal->slaughter_date?->toDateString(),
                    'participants_count' => $animal->participants->count(),
                    'participants' => $animal->participants->map(fn (QurbanParticipant $p): array => [
                        'id' => $p->id,
                        'participant_name' => $p->participant_name,
                        'on_behalf_of' => $p->on_behalf_of,
                        'share_count' => $p->share_count,
                        'payment_amount' => $p->payment_amount,
                        'payment_status' => $p->payment_status->value,
                        'payment_status_label' => $p->payment_status->label(),
                        'reference_code' => $p->submission?->receipt_code ?? $p->submission?->reference_code,
                    ])->values()->all(),
                ];
            })->values()->all();
        }

        return Inertia::render('Reports/Index', [
            'periods' => $periods->values()->all(),
            'selectedPeriod' => $selectedPeriod,
            'officialSummary' => $selectedPeriod ? $this->zakatService->getPublicBoardSummary($selectedPeriod, 0) : null,
            'takjilSummary' => $takjilSummary,
            'rows' => $rows,
            'qurbanSummary' => $qurbanSummary,
            'qurbanRows' => $qurbanRows,
            'canViewQurban' => $canViewQurban,
            'filters' => [
                'period_id' => $selectedPeriodId,
                'status' => $status,
            ],
            'isReadOnly' => $request->user()->isPengawas(),
            'canAccessArchive' => $canAccessArchive,
            'isArchivePeriod' => $selectedPeriod !== null && ! $selectedPeriod->is_active,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', ZakatTransaction::class);

        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $canAccessArchive = AppSettingController::canUserAccessArchive($request->user());
        [$selectedPeriodId] = $this->resolveAuthorizedPeriod($request, $activePeriod, $canAccessArchive);

        $status = $request->string('status')->trim()->toString() ?: 'verified';
        if (! in_array($status, ['all', 'verified', 'pending', 'rejected'], true)) {
            $status = 'verified';
        }

        $filename = 'laporan-zakat-remas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($selectedPeriodId, $status): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Buku Besar',
                'Kode Kuitansi',
                'Tanggal Verifikasi',
                'Nama Muzakki',
                'RT/RW',
                'Status',
                'Fitrah (Jiwa)',
                'Fitrah Beras (kg)',
                'Fitrah Uang (Rp)',
                'Zakat Mal Beras (kg)',
                'Zakat Mal Uang (Rp)',
                'Fidyah (Hari)',
                'Fidyah Beras (kg)',
                'Fidyah Uang (Rp)',
                'Infaq Beras (kg)',
                'Infaq Uang (Rp)',
                'Sedekah Beras (kg)',
                'Sedekah Uang (Rp)',
                'Total Beras (kg)',
                'Total Uang (Rp)',
            ]);

            if ($selectedPeriodId) {
                ZakatTransaction::query()
                    ->with(['items', 'verifier:id,name'])
                    ->where('period_id', $selectedPeriodId)
                    ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                    ->orderBy('verified_at')
                    ->orderBy('id')
                    ->chunk(200, function ($transactions) use ($handle): void {
                        foreach ($transactions as $tx) {
                            $row = $this->mapLedgerRow($tx);
                            fputcsv($handle, [
                                $this->safeCsvCell($row['ledger_ref'] ?? ''),
                                $this->safeCsvCell($row['receipt_code'] ?? ''),
                                $this->safeCsvCell($row['verified_at'] ?? ''),
                                $this->safeCsvCell($row['muzakki_name']),
                                $this->safeCsvCell($row['rt_rw'] ?? ''),
                                $this->safeCsvCell($row['status_label']),
                                $row['fitrah_jiwa'],
                                $row['fitrah_rice_kg'],
                                $row['fitrah_cash'],
                                $row['mal_rice_kg'],
                                $row['mal_cash'],
                                $row['fidyah_hari'],
                                $row['fidyah_rice_kg'],
                                $row['fidyah_cash'],
                                $row['infaq_rice_kg'],
                                $row['infaq_cash'],
                                $row['sedekah_rice_kg'],
                                $row['sedekah_cash'],
                                $row['total_rice_kg'],
                                $row['total_cash_amount'],
                            ]);
                        }
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportQurbanCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', QurbanAnimal::class);

        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $canAccessArchive = AppSettingController::canUserAccessArchive($request->user());
        [$selectedPeriodId] = $this->resolveAuthorizedPeriod($request, $activePeriod, $canAccessArchive);

        $animalType = $request->string('animal_type')->trim()->toString();
        $allowedTypes = array_map(fn (QurbanAnimalType $t): string => $t->value, QurbanAnimalType::cases());
        if (! in_array($animalType, $allowedTypes, true)) {
            $animalType = '';
        }

        $filename = 'laporan-qurban-remas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($selectedPeriodId, $animalType): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Hewan',
                'Jenis Hewan',
                'Varian',
                'Label',
                'Status Hewan',
                'Tanggal Sembelih',
                'Harga Hewan (Rp)',
                'Nama Shohibul Qurban',
                'Atas Nama',
                'No. WA',
                'Alamat',
                'Jumlah Bagian',
                'Nominal Bayar (Rp)',
                'Status Bayar',
                'Tampil di Papan',
                'Kode Pengajuan',
                'Catatan Peserta',
            ]);

            if ($selectedPeriodId) {
                QurbanAnimal::query()
                    ->where('period_id', $selectedPeriodId)
                    ->when($animalType !== '', fn ($q) => $q->where('animal_type', $animalType))
                    ->with(['participants.submission:id,reference_code,receipt_code'])
                    ->orderBy('animal_type')
                    ->orderBy('animal_code')
                    ->chunk(100, function ($animals) use ($handle): void {
                        foreach ($animals as $animal) {
                            if ($animal->participants->isEmpty()) {
                                fputcsv($handle, [
                                    $this->safeCsvCell($animal->animal_code),
                                    $this->safeCsvCell($animal->animal_type->label()),
                                    $this->safeCsvCell($animal->variant_name ?? ''),
                                    $this->safeCsvCell($animal->label ?? ''),
                                    $this->safeCsvCell($animal->status->label()),
                                    $this->safeCsvCell($animal->slaughter_date?->toDateString() ?? ''),
                                    $animal->price_amount ?? 0,
                                    '',
                                    '',
                                    '',
                                    '',
                                    0,
                                    0,
                                    '',
                                    '',
                                    '',
                                    '',
                                ]);

                                continue;
                            }

                            foreach ($animal->participants as $p) {
                                fputcsv($handle, [
                                    $this->safeCsvCell($animal->animal_code),
                                    $this->safeCsvCell($animal->animal_type->label()),
                                    $this->safeCsvCell($animal->variant_name ?? ''),
                                    $this->safeCsvCell($animal->label ?? ''),
                                    $this->safeCsvCell($animal->status->label()),
                                    $this->safeCsvCell($animal->slaughter_date?->toDateString() ?? ''),
                                    $animal->price_amount ?? 0,
                                    $this->safeCsvCell($p->participant_name),
                                    $this->safeCsvCell($p->on_behalf_of ?? ''),
                                    $this->safeCsvCell($p->phone),
                                    $this->safeCsvCell($p->address),
                                    $p->share_count,
                                    $p->payment_amount ?? 0,
                                    $this->safeCsvCell($p->payment_status->label()),
                                    $p->show_on_board ? 'Ya' : 'Hamba Allah',
                                    $this->safeCsvCell($p->submission?->receipt_code ?? $p->submission?->reference_code ?? ''),
                                    $this->safeCsvCell($p->notes ?? ''),
                                ]);
                            }
                        }
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printView(Request $request): Response
    {
        Gate::authorize('viewAny', ZakatTransaction::class);

        $activePeriod = Period::query()->where('is_active', true)->orderByDesc('id')->first();
        $canAccessArchive = AppSettingController::canUserAccessArchive($request->user());
        [$selectedPeriodId, $selectedPeriod] = $this->resolveAuthorizedPeriod($request, $activePeriod, $canAccessArchive);

        $rows = $selectedPeriodId
            ? ZakatTransaction::query()
                ->with(['items', 'verifier:id,name'])
                ->where('period_id', $selectedPeriodId)
                ->where('status', VerificationStatus::Verified)
                ->orderBy('verified_at')
                ->orderBy('id')
                ->get()
                ->map(fn (ZakatTransaction $tx): array => $this->mapLedgerRow($tx))
                ->values()
                ->all()
            : [];

        return Inertia::render('Reports/PrintLedger', [
            'orgProfile' => AppSetting::query()->where('key', 'org_profile')->value('value') ?? [],
            'selectedPeriod' => $selectedPeriod,
            'officialSummary' => $selectedPeriod ? $this->zakatService->getPublicBoardSummary($selectedPeriod, 0) : null,
            'rows' => $rows,
            'printedAt' => now()->toIso8601String(),
        ]);
    }

    private function resolveAuthorizedPeriod(Request $request, ?Period $activePeriod, bool $canAccessArchive): array
    {
        $requestedPeriodId = $request->integer('period_id');

        if ($requestedPeriodId > 0) {
            if (! $canAccessArchive && (! $activePeriod || $requestedPeriodId !== $activePeriod->id)) {
                abort(403, 'Akses arsip periode sebelumnya dikunci oleh System Admin.');
            }

            $selected = Period::query()->find($requestedPeriodId);

            if (! $selected && ! $canAccessArchive) {
                return [$activePeriod?->id, $activePeriod];
            }

            return [$selected?->id, $selected];
        }

        if ($activePeriod) {
            return [$activePeriod->id, $activePeriod];
        }

        if ($canAccessArchive) {
            $latest = Period::query()->orderByDesc('id')->first();

            return [$latest?->id, $latest];
        }

        return [null, null];
    }

    private function mapLedgerRow(ZakatTransaction $tx): array
    {
        $row = [
            'id' => $tx->id,
            'ledger_ref' => $tx->ledger_ref,
            'receipt_code' => $tx->receipt_code,
            'muzakki_name' => $tx->muzakki_name,
            'rt_rw' => $tx->rt_rw,
            'status' => $tx->status->value,
            'status_label' => $tx->status->label(),
            'verified_at' => $tx->verified_at?->toIso8601String(),
            'verified_by_name' => $tx->verifier?->name,
            'fitrah_jiwa' => 0,
            'fitrah_rice_kg' => 0.0,
            'fitrah_cash' => 0,
            'mal_rice_kg' => 0.0,
            'mal_cash' => 0,
            'fidyah_hari' => 0,
            'fidyah_rice_kg' => 0.0,
            'fidyah_cash' => 0,
            'infaq_rice_kg' => 0.0,
            'infaq_cash' => 0,
            'sedekah_rice_kg' => 0.0,
            'sedekah_cash' => 0,
            'total_rice_kg' => 0.0,
            'total_cash_amount' => 0,
        ];

        foreach ($tx->items as $item) {
            $rice = $item->payment_medium === PaymentMedium::Beras ? round((float) ($item->rice_kg ?? 0), 2) : 0.0;
            $cash = $item->payment_medium === PaymentMedium::Uang ? (int) ($item->cash_amount ?? 0) : 0;
            $qty = (int) ($item->qty ?? 0);

            $row['total_rice_kg'] = round($row['total_rice_kg'] + $rice, 2);
            $row['total_cash_amount'] += $cash;

            match ($item->category) {
                ZakatCategory::ZakatFitrah => (function () use (&$row, $qty, $rice, $cash): void {
                    $row['fitrah_jiwa'] += $qty;
                    $row['fitrah_rice_kg'] = round($row['fitrah_rice_kg'] + $rice, 2);
                    $row['fitrah_cash'] += $cash;
                })(),
                ZakatCategory::ZakatMal => (function () use (&$row, $rice, $cash): void {
                    $row['mal_rice_kg'] = round($row['mal_rice_kg'] + $rice, 2);
                    $row['mal_cash'] += $cash;
                })(),
                ZakatCategory::Fidyah => (function () use (&$row, $qty, $rice, $cash): void {
                    $row['fidyah_hari'] += $qty;
                    $row['fidyah_rice_kg'] = round($row['fidyah_rice_kg'] + $rice, 2);
                    $row['fidyah_cash'] += $cash;
                })(),
                ZakatCategory::Infaq => (function () use (&$row, $rice, $cash): void {
                    $row['infaq_rice_kg'] = round($row['infaq_rice_kg'] + $rice, 2);
                    $row['infaq_cash'] += $cash;
                })(),
                ZakatCategory::Sedekah => (function () use (&$row, $rice, $cash): void {
                    $row['sedekah_rice_kg'] = round($row['sedekah_rice_kg'] + $rice, 2);
                    $row['sedekah_cash'] += $cash;
                })(),
            };
        }

        return $row;
    }

    private function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}