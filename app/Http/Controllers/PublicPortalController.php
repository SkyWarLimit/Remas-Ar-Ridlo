<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMedium;
use App\Enums\PeriodType;
use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Enums\VerificationStatus;
use App\Enums\ZakatCategory;
use App\Http\Requests\LookupZakatRequest;
use App\Http\Requests\StoreQurbanSubmissionRequest;
use App\Http\Requests\StoreTakjilDonationRequest;
use App\Http\Requests\StoreZakatTransactionRequest;
use App\Models\AppSetting;
use App\Models\Event;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\QurbanSubmission;
use App\Models\RoutineSchedule;
use App\Models\ZakatTransaction;
use App\Services\QurbanService;
use App\Services\TakjilService;
use App\Services\ZakatService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly ZakatService $zakatService,
        private readonly TakjilService $takjilService,
        private readonly QurbanService $qurbanService
    ) {}

    public function home(): Response
    {
        $activePeriod = $this->activePeriod();
        $settings = $this->loadPublicSettings();
        $boardEnabled = (bool) data_get($settings, 'public_board.enabled', true);

        $homeHero = Cache::rememberForever(AppSettingController::HOME_HERO_CACHE_KEY, function (): array {
            $value = AppSetting::query()->where('key', 'home_hero')->value('value');

            return is_array($value) ? $value : [];
        });

        $boardType = $activePeriod?->type?->value;
        $zakatBoard = ($activePeriod && $boardEnabled && $activePeriod->type === PeriodType::Ramadan)
            ? $this->zakatService->getPublicBoardSummary($activePeriod)
            : null;
        $qurbanBoard = ($activePeriod && $boardEnabled && $activePeriod->type === PeriodType::IdulAdha)
            ? $this->qurbanService->getPublicBoardSummary($activePeriod)
            : null;

        return Inertia::render('Public/Home', [
            'orgProfile' => $settings['org_profile'] ?? [],
            'selfService' => $settings['self_service'] ?? [
                'zakat_enabled' => true,
                'zakat_rice_enabled' => true,
                'takjil_enabled' => true,
                'qurban_enabled' => true,
            ],
            'heroContent' => [
                'greeting_title' => $homeHero['greeting_title'] ?? null,
                'greeting_description' => $homeHero['greeting_description'] ?? null,
                'ramadan_title' => $homeHero['ramadan_title'] ?? null,
                'ramadan_description' => $homeHero['ramadan_description'] ?? null,
                'qurban_title' => $homeHero['qurban_title'] ?? null,
                'qurban_description' => $homeHero['qurban_description'] ?? null,
                'agenda_title' => $homeHero['agenda_title'] ?? null,
                'agenda_description' => $homeHero['agenda_description'] ?? null,
            ],
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'type' => $activePeriod->type->value,
                'type_label' => $activePeriod->type->label(),
                'start_date' => $activePeriod->start_date?->toDateString(),
                'end_date' => $activePeriod->end_date?->toDateString(),
                'settings' => $activePeriod->settings,
            ] : null,
            'boardType' => $boardType,
            'board' => $zakatBoard,
            'qurbanBoard' => $qurbanBoard,
            'upcomingSchedules' => RoutineSchedule::query()
                ->select(['id', 'schedule_type', 'event_date', 'start_time', 'speaker_name', 'topic', 'location', 'poster_path'])
                ->where('status', 'published')
                ->whereDate('event_date', '>=', today())
                ->orderBy('event_date')
                ->limit(4)
                ->get(),
            'upcomingEvents' => Event::query()
                ->select(['id', 'title', 'slug', 'event_category', 'start_date', 'end_date', 'location', 'poster_path'])
                ->where('status', 'published')
                ->orderByDesc('start_date')
                ->limit(3)
                ->get(),
        ]);
    }

    public function boardData(): JsonResponse
    {
        $activePeriod = $this->activePeriod();
        $boardEnabled = (bool) data_get(
            AppSetting::query()->where('key', 'public_board')->value('value'),
            'enabled',
            true
        );

        if (! $activePeriod || ! $boardEnabled || $activePeriod->type !== PeriodType::Ramadan) {
            return response()->json(['enabled' => false, 'data' => null]);
        }

        return response()->json([
            'enabled' => true,
            'data' => $this->zakatService->getPublicBoardSummary($activePeriod),
        ]);
    }

    public function qurbanBoardData(): JsonResponse
    {
        $activePeriod = $this->activePeriod();
        $boardEnabled = (bool) data_get(
            AppSetting::query()->where('key', 'public_board')->value('value'),
            'enabled',
            true
        );

        if (! $activePeriod || ! $boardEnabled || $activePeriod->type !== PeriodType::IdulAdha) {
            return response()->json(['enabled' => false, 'data' => null]);
        }

        return response()->json([
            'enabled' => true,
            'data' => $this->qurbanService->getPublicBoardSummary($activePeriod),
        ]);
    }

    public function qurbanInfo(Request $request): Response
    {
        $activePeriod = $this->activePeriod();
        $isIdulAdhaActive = $activePeriod?->type === PeriodType::IdulAdha;
        $period = $isIdulAdhaActive ? $activePeriod : null;

        $settings = $this->loadPublicSettings();
        $boardSetting = $settings['public_board'] ?? [];
        $boardEnabled = (bool) data_get($boardSetting, 'enabled', true);
        $showList = (bool) data_get($boardSetting, 'show_qurban_list', true);
        $qurbanEnabled = $isIdulAdhaActive && (bool) data_get($settings, 'self_service.qurban_enabled', true);

        $animalType = $request->string('animal_type')->trim()->toString();
        $allowedTypes = array_map(fn (QurbanAnimalType $t): string => $t->value, QurbanAnimalType::cases());
        if (! in_array($animalType, $allowedTypes, true)) {
            $animalType = '';
        }

        $status = $request->string('status')->trim()->toString();
        $allowedStatuses = ['registered', 'paid', 'slaughtered', 'distributed'];
        if (! in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $animals = null;
        $summary = null;
        $incompleteCows = [];

        if ($period && $boardEnabled) {
            $summary = $this->qurbanService->buildPeriodSummary($period->id);
            $incompleteCows = $this->qurbanService->getPublicIncompleteCows($period->id);

            if ($showList) {
                $animals = QurbanAnimal::query()
                    ->where('period_id', $period->id)
                    ->where('status', '!=', QurbanAnimalStatus::Cancelled->value)
                    ->when($animalType !== '', fn ($q) => $q->where('animal_type', $animalType))
                    ->when($status !== '', fn ($q) => $q->where('status', $status))
                    ->with([
                        'participants:id,qurban_animal_id,participant_name,on_behalf_of,address,share_count,show_on_board,hide_address_on_board',
                    ])
                    ->orderBy('animal_type')
                    ->orderBy('animal_code')
                    ->paginate(12)
                    ->withQueryString()
                    ->through(fn (QurbanAnimal $a): array => $this->qurbanService->formatPublicAnimal($a));
            }
        }

        return Inertia::render('Public/QurbanInfo', [
            'period' => $period ? [
                'id' => $period->id,
                'name' => $period->name,
                'is_active' => $period->is_active,
                'start_date' => $period->start_date?->toDateString(),
                'end_date' => $period->end_date?->toDateString(),
            ] : null,
            'periodActive' => $isIdulAdhaActive,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'boardEnabled' => $boardEnabled,
            'showList' => $showList,
            'qurbanEnabled' => $qurbanEnabled,
            'summary' => $summary,
            'incompleteCows' => $incompleteCows,
            'animals' => $animals,
            'filters' => [
                'animal_type' => $animalType,
                'status' => $status,
            ],
            'orgProfile' => $settings['org_profile'] ?? [],
        ]);
    }

    public function createQurban(Request $request): Response
    {
        $activePeriod = $this->activePeriod();
        $isIdulAdhaActive = $activePeriod?->type === PeriodType::IdulAdha;
        $settings = $this->loadPublicSettings();

        $prefillAnimalId = $request->integer('hewan') > 0 ? $request->integer('hewan') : null;

        return Inertia::render('Public/QurbanForm', [
            'period' => $isIdulAdhaActive ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'start_date' => $activePeriod->start_date?->toDateString(),
                'end_date' => $activePeriod->end_date?->toDateString(),
            ] : null,
            'periodActive' => $isIdulAdhaActive,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'enabled' => $isIdulAdhaActive && (bool) data_get($settings, 'self_service.qurban_enabled', true),
            'variants' => $isIdulAdhaActive ? $this->qurbanService->getPeriodVariants($activePeriod) : [],
            'incompleteCows' => $isIdulAdhaActive ? $this->qurbanService->getPublicIncompleteCows($activePeriod->id) : [],
            'prefillAnimalId' => $prefillAnimalId,
            'paymentQris' => $this->qurbanService->getPublicPaymentSettings(),
            'orgProfile' => $settings['org_profile'] ?? [],
        ]);
    }

    public function storeQurban(StoreQurbanSubmissionRequest $request): RedirectResponse
    {
        $activePeriod = $this->activePeriod();
        if (! $activePeriod || $activePeriod->type !== PeriodType::IdulAdha) {
            return back()
                ->withErrors(['form' => 'Layanan pendaftaran qurban sedang tidak aktif karena saat ini di luar periode Idul Adha.'])
                ->withInput();
        }

        try {
            $submission = $this->qurbanService->submitSubmission(
                $activePeriod,
                $request->validated(),
                $request->file('payment_proof'),
                null
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('public.qurban.create')
            ->with('success', 'Pengajuan qurban berhasil dikirim dan sedang menunggu verifikasi panitia.')
            ->with('submitted_qurban_reference', [
                'code' => $submission->reference_code,
                'status' => $submission->status->value,
                'status_label' => $submission->status->label(),
                'variant_name' => $submission->variant_name,
                'share_count' => $submission->share_count,
                'payment_plan' => $submission->payment_plan,
            ]);
    }

    public function lookupQurbanForm(Request $request): Response
    {
        $activePeriod = $this->activePeriod();
        $prefillCode = mb_strtoupper(trim($request->string('kode')->toString()));

        return Inertia::render('Public/QurbanLookup', [
            'prefillCode' => $prefillCode,
            'lookupResult' => null,
            'periodActive' => $activePeriod?->type === PeriodType::IdulAdha,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'orgProfile' => AppSetting::query()->where('key', 'org_profile')->value('value') ?? [],
        ]);
    }

    public function lookupQurban(LookupZakatRequest $request): Response|RedirectResponse
    {
        $validated = $request->validated();
        $code = $validated['code'];
        $phoneInput = $validated['phone_verify'];

        $query = QurbanSubmission::query()->with([
            'period:id,name',
            'targetAnimal:id,animal_code,animal_type,variant_name,label,status',
        ]);

        $submission = null;
        if (preg_match('/^(?:QRB[\s\-]*)?REF[\s\-]*0*(\d+)$/', $code, $matches) === 1) {
            if (strlen($matches[1]) <= 18) {
                $id = (int) $matches[1];
                if ($id > 0) {
                    $submission = $query->where('id', $id)->first();
                }
            }
        } else {
            $submission = $query
                ->where('reference_code', $code)
                ->orWhere('receipt_code', $code)
                ->first();
        }

        if (! $submission || ! $this->matchesLookupPhone($submission->contact_phone, $phoneInput)) {
            return back()
                ->withErrors([
                    'lookup' => 'Data pengajuan qurban tidak ditemukan atau verifikasi nomor WhatsApp tidak cocok.',
                ])
                ->withInput();
        }

        $activePeriod = $this->activePeriod();
        $displayCode = $submission->receipt_code ?: $submission->reference_code;
        $orgProfile = AppSetting::query()->where('key', 'org_profile')->value('value') ?? [];

        return Inertia::render('Public/QurbanLookup', [
            'prefillCode' => $displayCode,
            'periodActive' => $activePeriod?->type === PeriodType::IdulAdha,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'lookupResult' => [
                'reference_code' => $submission->reference_code,
                'receipt_code' => $submission->receipt_code,
                'status' => $submission->status->value,
                'status_label' => $submission->status->label(),
                'reject_reason' => $submission->status === VerificationStatus::Rejected
                    ? $submission->reject_reason
                    : null,
                'contact_name_masked' => $this->maskName($submission->contact_name),
                'phone_masked' => $this->maskPhone($submission->contact_phone),
                'period_name' => $submission->period?->name,
                'variant_name' => $submission->variant_name,
                'animal_type_label' => $submission->animal_type->label(),
                'registration_mode' => $submission->registration_mode,
                'share_count' => $submission->share_count,
                'payment_plan' => $submission->payment_plan,
                'declared_payment_amount' => $submission->declared_payment_amount,
                'estimated_total_amount' => $submission->estimated_total_amount,
                'allocated_animal' => $submission->status === VerificationStatus::Verified && $submission->targetAnimal ? [
                    'animal_code' => $submission->targetAnimal->animal_code,
                    'variant_name' => $submission->targetAnimal->variant_name,
                    'label' => $submission->targetAnimal->label,
                    'status_label' => $submission->targetAnimal->status->label(),
                ] : null,
                'submitted_at' => $submission->created_at?->toIso8601String(),
                'verified_at' => $submission->verified_at?->toIso8601String(),
                'wa_committee_url' => $this->buildCommitteeWaUrl($orgProfile, (string) $displayCode, 'qurban'),
            ],
            'orgProfile' => $orgProfile,
        ]);
    }

    public function createZakat(): Response
    {
        $activePeriod = $this->activePeriod();
        $isRamadanActive = $activePeriod?->type === PeriodType::Ramadan;
        $settings = $this->loadPublicSettings();
        $qris = $settings['payment_qris'] ?? [];
        $qrisPath = $qris['qris_image_path'] ?? null;

        return Inertia::render('Public/ZakatForm', [
            'period' => $isRamadanActive ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'settings' => $activePeriod->settings,
            ] : null,
            'periodActive' => $isRamadanActive,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'enabled' => $isRamadanActive && (bool) data_get($settings, 'self_service.zakat_enabled', true),
            'riceEnabled' => $isRamadanActive && (bool) data_get($settings, 'self_service.zakat_rice_enabled', true),
            'paymentQris' => [
                'qris_image_url' => (is_string($qrisPath) && $qrisPath !== '' && Storage::disk('public')->exists($qrisPath))
                    ? Storage::disk('public')->url($qrisPath)
                    : null,
                'qris_label' => $qris['qris_label'] ?? null,
                'bank_account_info' => $qris['bank_account_info'] ?? null,
            ],
            'orgProfile' => $settings['org_profile'] ?? [],
            'categories' => array_map(
                fn (ZakatCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
                ZakatCategory::cases()
            ),
            'mediums' => array_map(
                fn (PaymentMedium $m): array => ['value' => $m->value, 'label' => $m->label()],
                PaymentMedium::cases()
            ),
        ]);
    }

    public function storeZakat(StoreZakatTransactionRequest $request): RedirectResponse
    {
        $activePeriod = $this->activePeriod();
        if (! $activePeriod || $activePeriod->type !== PeriodType::Ramadan) {
            return back()
                ->withErrors(['form' => 'Layanan pengajuan zakat sedang tidak aktif karena saat ini di luar periode Ramadan.'])
                ->withInput();
        }

        $validated = $request->validated();

        try {
            $transaction = $this->zakatService->submitSelfService(
                $validated,
                $validated['items'],
                $request->file('payment_proof')
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        $refCode = 'REF-'.str_pad((string) $transaction->id, 4, '0', STR_PAD_LEFT);

        return redirect()
            ->route('public.zakat.create')
            ->with('success', 'Pengajuan berhasil dikirim dan sedang menunggu verifikasi panitia.')
            ->with('submitted_reference', [
                'code' => $refCode,
                'status' => $transaction->status->value,
                'status_label' => $transaction->status->label(),
            ]);
    }

    public function takjilCalendar(): Response
    {
        $activePeriod = $this->activePeriod();
        $isRamadanActive = $activePeriod?->type === PeriodType::Ramadan;
        $settings = $this->loadPublicSettings();

        return Inertia::render('Public/TakjilCalendar', [
            'period' => $isRamadanActive ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'start_date' => $activePeriod->start_date?->toDateString(),
            ] : null,
            'periodActive' => $isRamadanActive,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'calendar' => $isRamadanActive ? $this->takjilService->getPublicCalendar($activePeriod) : null,
            'enabled' => $isRamadanActive && (bool) data_get($settings, 'self_service.takjil_enabled', true),
            'orgProfile' => $settings['org_profile'] ?? [],
        ]);
    }

    public function storeTakjil(StoreTakjilDonationRequest $request): RedirectResponse
    {
        $activePeriod = $this->activePeriod();
        if (! $activePeriod || $activePeriod->type !== PeriodType::Ramadan) {
            return back()
                ->withErrors(['form' => 'Layanan pendaftaran takjil sedang tidak aktif karena saat ini di luar periode Ramadan.'])
                ->withInput();
        }

        try {
            $donation = $this->takjilService->submitSelfService($request->validated());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('public.takjil.index')
            ->with('success', "Pendaftaran takjil hari ke-{$donation->ramadan_day} berhasil dikirim dan menunggu verifikasi panitia.");
    }

    /**
     * Kuitansi digital bertanda tangan (signed URL) tetap dapat dibuka lintas periode.
     */
    public function receipt(ZakatTransaction $zakatTransaction): Response
    {
        if ($zakatTransaction->status !== VerificationStatus::Verified) {
            abort(404);
        }

        $zakatTransaction->load([
            'period:id,name',
            'items:id,zakat_transaction_id,category,payment_medium,qty,rice_kg,cash_amount',
        ]);

        return Inertia::render('Public/Receipt', [
            'orgProfile' => AppSetting::query()->where('key', 'org_profile')->value('value') ?? [],
            'receipt' => [
                'receipt_code' => $zakatTransaction->receipt_code,
                'ledger_ref' => $zakatTransaction->ledger_ref,
                'muzakki_name' => $zakatTransaction->muzakki_name,
                'address' => $zakatTransaction->address,
                'rt_rw' => $zakatTransaction->rt_rw,
                'show_on_board' => $zakatTransaction->show_on_board,
                'hide_address_on_board' => $zakatTransaction->hide_address_on_board,
                'status' => $zakatTransaction->status->value,
                'status_label' => $zakatTransaction->status->label(),
                'verified_at' => $zakatTransaction->verified_at?->toIso8601String(),
                'period_name' => $zakatTransaction->period?->name,
                'items' => $zakatTransaction->items->map(fn ($item): array => [
                    'category' => $item->category->value,
                    'category_label' => $item->category->label(),
                    'payment_medium' => $item->payment_medium->value,
                    'qty' => $item->qty,
                    'rice_kg' => $item->rice_kg !== null ? (float) $item->rice_kg : null,
                    'cash_amount' => $item->cash_amount,
                ])->values()->all(),
            ],
        ]);
    }

    public function lookupZakatForm(Request $request): Response
    {
        $activePeriod = $this->activePeriod();
        $isRamadanActive = $activePeriod?->type === PeriodType::Ramadan;
        $prefillCode = $isRamadanActive
            ? mb_strtoupper(trim($request->string('kode')->toString()))
            : '';

        return Inertia::render('Public/ZakatLookup', [
            'prefillCode' => $prefillCode,
            'lookupResult' => null,
            'periodActive' => $isRamadanActive,
            'periodMode' => $activePeriod?->type?->value ?? 'off_season',
            'activePeriodName' => $activePeriod?->name,
            'orgProfile' => AppSetting::query()->where('key', 'org_profile')->value('value') ?? [],
        ]);
    }

    public function lookupZakat(LookupZakatRequest $request): Response|RedirectResponse
    {
        $activePeriod = $this->activePeriod();
        if (! $activePeriod || $activePeriod->type !== PeriodType::Ramadan) {
            return back()->withErrors([
                'lookup' => 'Layanan cek status zakat sedang tidak aktif karena saat ini berada di luar periode Ramadan.',
            ]);
        }

        $validated = $request->validated();
        $code = $validated['code'];
        $phoneInput = $validated['phone_verify'];

        $query = ZakatTransaction::query()->with([
            'period:id,name',
            'items:id,zakat_transaction_id,category,payment_medium,qty,rice_kg,cash_amount',
        ]);

        $transaction = null;
        if (preg_match('/^REF[\s\-]*0*(\d+)$/', $code, $matches) === 1) {
            if (strlen($matches[1]) <= 18) {
                $id = (int) $matches[1];
                if ($id > 0) {
                    $transaction = $query->where('id', $id)->first();
                }
            }
        } else {
            $transaction = $query->where('receipt_code', $code)->first();
        }

        if (! $transaction || ! $this->matchesLookupPhone($transaction->phone, $phoneInput)) {
            return back()
                ->withErrors([
                    'lookup' => 'Data pengajuan tidak ditemukan atau verifikasi nomor WhatsApp tidak cocok.',
                ])
                ->withInput();
        }

        $refCode = 'REF-'.str_pad((string) $transaction->id, 4, '0', STR_PAD_LEFT);
        $displayCode = $transaction->receipt_code ?: $refCode;
        $orgProfile = AppSetting::query()->where('key', 'org_profile')->value('value') ?? [];

        $totalRiceKg = round((float) $transaction->items
            ->where('payment_medium', PaymentMedium::Beras)
            ->sum(fn ($item) => (float) ($item->rice_kg ?? 0)), 2);

        $totalCashAmount = (int) $transaction->items
            ->where('payment_medium', PaymentMedium::Uang)
            ->sum(fn ($item) => (int) ($item->cash_amount ?? 0));

        $receiptUrl = $transaction->status === VerificationStatus::Verified
            ? URL::signedRoute('receipts.show', ['zakatTransaction' => $transaction->id])
            : null;

        return Inertia::render('Public/ZakatLookup', [
            'prefillCode' => $displayCode,
            'periodActive' => true,
            'periodMode' => PeriodType::Ramadan->value,
            'activePeriodName' => $activePeriod->name,
            'lookupResult' => [
                'reference_code' => $refCode,
                'receipt_code' => $transaction->receipt_code,
                'status' => $transaction->status->value,
                'status_label' => $transaction->status->label(),
                'reject_reason' => $transaction->status === VerificationStatus::Rejected
                    ? $transaction->reject_reason
                    : null,
                'muzakki_name_masked' => $this->maskName($transaction->muzakki_name),
                'phone_masked' => $this->maskPhone($transaction->phone),
                'period_name' => $transaction->period?->name,
                'submitted_at' => $transaction->created_at?->toIso8601String(),
                'verified_at' => $transaction->verified_at?->toIso8601String(),
                'total_rice_kg' => $totalRiceKg,
                'total_cash_amount' => $totalCashAmount,
                'items' => $transaction->items->map(fn ($item): array => [
                    'category' => $item->category->value,
                    'category_label' => $item->category->label(),
                    'payment_medium' => $item->payment_medium->value,
                    'qty' => $item->qty,
                    'rice_kg' => $item->rice_kg !== null ? (float) $item->rice_kg : null,
                    'cash_amount' => $item->cash_amount,
                ])->values()->all(),
                'receipt_url' => $receiptUrl,
                'wa_committee_url' => $this->buildCommitteeWaUrl($orgProfile, $displayCode),
            ],
            'orgProfile' => $orgProfile,
        ]);
    }

    public function about(): Response
    {
        $about = Cache::rememberForever(AppSettingController::ABOUT_CACHE_KEY, function (): array {
            $value = AppSetting::query()->where('key', 'about_page')->value('value');

            return is_array($value) ? $value : [];
        });

        $mosqueAbout = Cache::rememberForever(AppSettingController::MOSQUE_ABOUT_CACHE_KEY, function (): array {
            $value = AppSetting::query()->where('key', 'mosque_about_page')->value('value');

            return is_array($value) ? $value : [];
        });

        $orgProfile = AppSetting::query()->where('key', 'org_profile')->value('value') ?? [];

        return Inertia::render('Public/About', [
            'about' => [
                'headline' => $about['headline'] ?? null,
                'history' => $about['history'] ?? null,
                'vision' => $about['vision'] ?? null,
                'mission' => $about['mission'] ?? null,
                'officers' => AppSettingController::formatOfficersWithUrls($about['officers'] ?? []),
                'maps_url' => $about['maps_url'] ?? null,
                'social_instagram' => $about['social_instagram'] ?? null,
                'email' => $about['email'] ?? null,
            ],
            'mosqueAbout' => [
                'headline' => $mosqueAbout['headline'] ?? null,
                'history' => $mosqueAbout['history'] ?? null,
                'vision' => $mosqueAbout['vision'] ?? null,
                'mission' => $mosqueAbout['mission'] ?? null,
                'officers' => AppSettingController::formatOfficersWithUrls($mosqueAbout['officers'] ?? []),
                'maps_url' => $mosqueAbout['maps_url'] ?? null,
                'social_instagram' => $mosqueAbout['social_instagram'] ?? null,
                'email' => $mosqueAbout['email'] ?? null,
            ],
            'orgProfile' => [
                'organization_name' => $orgProfile['organization_name'] ?? 'Remas Ar-Ridlo',
                'mosque_name' => $orgProfile['mosque_name'] ?? 'Masjid Ar-Ridlo',
                'address' => $orgProfile['address'] ?? null,
                'whatsapp_committee' => $orgProfile['whatsapp_committee'] ?? null,
            ],
        ]);
    }

    public function routineSchedules(Request $request): Response
    {
        $scheduleType = $request->string('schedule_type')->trim()->toString();
        $allowedTypes = ['pengajian_ahad_subuh', 'pengajian_ahad_maghrib', 'khotib_jumat'];
        if (! in_array($scheduleType, $allowedTypes, true)) {
            $scheduleType = '';
        }

        $timeFilter = $request->string('time')->trim()->toString();
        if (! in_array($timeFilter, ['upcoming', 'past', 'all'], true)) {
            $timeFilter = 'upcoming';
        }

        $search = $request->string('search')->trim()->toString();

        $query = RoutineSchedule::query()
            ->select([
                'id',
                'schedule_type',
                'event_date',
                'start_time',
                'speaker_name',
                'imam_name',
                'muadzin_name',
                'topic',
                'location',
                'poster_path',
                'note',
                'status',
            ])
            ->whereIn('status', ['published', 'cancelled'])
            ->when($scheduleType !== '', fn ($q) => $q->where('schedule_type', $scheduleType))
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("LOWER(COALESCE(speaker_name, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(imam_name, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(muadzin_name, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(topic, '')) LIKE ?", [$pattern]);
                });
            });

        if ($timeFilter === 'upcoming') {
            $query->whereDate('event_date', '>=', today())
                ->orderBy('event_date')
                ->orderBy('start_time');
        } elseif ($timeFilter === 'past') {
            $query->whereDate('event_date', '<', today())
                ->orderByDesc('event_date');
        } else {
            $query->orderByDesc('event_date');
        }

        return Inertia::render('Public/RoutineSchedules', [
            'schedules' => $query->paginate(12)->withQueryString(),
            'filters' => [
                'schedule_type' => $scheduleType,
                'time' => $timeFilter,
                'search' => $search,
            ],
        ]);
    }

    public function events(Request $request): Response
    {
        $category = $request->string('event_category')->trim()->toString();
        $allowedCategories = ['ramadan', 'idul_adha', 'maulid', 'isra_miraj', 'umum'];
        if (! in_array($category, $allowedCategories, true)) {
            $category = '';
        }

        $tab = $request->string('tab')->trim()->toString();
        if (! in_array($tab, ['active', 'completed', 'all'], true)) {
            $tab = 'active';
        }

        $search = $request->string('search')->trim()->toString();

        $query = Event::query()
            ->select([
                'id',
                'period_id',
                'title',
                'slug',
                'event_category',
                'description',
                'start_date',
                'end_date',
                'location',
                'poster_path',
                'status',
            ])
            ->with('period:id,name')
            ->withCount('sessions')
            ->when($category !== '', fn ($q) => $q->where('event_category', $category))
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->whereRaw('LOWER(title) LIKE ?', [$pattern]);
            });

        if ($tab === 'completed') {
            $query->where('status', 'completed')->orderByDesc('start_date');
        } elseif ($tab === 'all') {
            $query->whereIn('status', ['published', 'completed', 'cancelled'])
                ->orderByRaw("CASE WHEN status = 'published' THEN 0 WHEN status = 'cancelled' THEN 1 ELSE 2 END")
                ->orderByDesc('start_date');
        } else {
            $query->whereIn('status', ['published', 'cancelled'])
                ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
                ->orderByDesc('start_date');
        }

        return Inertia::render('Public/Events', [
            'events' => $query->paginate(12)->withQueryString(),
            'filters' => [
                'event_category' => $category,
                'tab' => $tab,
                'search' => $search,
            ],
        ]);
    }

    public function eventShow(Event $event): Response
    {
        if (! in_array($event->status, ['published', 'completed', 'cancelled'], true)) {
            abort(404);
        }

        $event->load([
            'period:id,name',
            'sessions' => fn ($q) => $q
                ->select([
                    'id',
                    'event_id',
                    'title',
                    'session_date',
                    'start_time',
                    'end_time',
                    'location',
                    'speaker_name',
                    'description',
                    'sort_order',
                ])
                ->orderBy('sort_order')
                ->orderBy('session_date')
                ->orderBy('start_time'),
        ]);

        return Inertia::render('Public/EventShow', [
            'event' => [
                'title' => $event->title,
                'slug' => $event->slug,
                'event_category' => $event->event_category,
                'description' => $event->description,
                'start_date' => $event->start_date?->toDateString(),
                'end_date' => $event->end_date?->toDateString(),
                'location' => $event->location,
                'poster_path' => $event->poster_path,
                'status' => $event->status,
                'period_name' => $event->period?->name,
                'sessions' => $event->sessions->map(fn ($session): array => [
                    'id' => $session->id,
                    'title' => $session->title,
                    'session_date' => $session->session_date?->toDateString(),
                    'start_time' => $session->start_time,
                    'end_time' => $session->end_time,
                    'location' => $session->location,
                    'speaker_name' => $session->speaker_name,
                    'description' => $session->description,
                ])->values()->all(),
            ],
        ]);
    }

    private function matchesLookupPhone(?string $storedPhone, string $inputDigits): bool
    {
        $storedDigits = preg_replace('/\D+/', '', (string) $storedPhone) ?? '';
        if ($storedDigits === '' || $inputDigits === '') {
            return false;
        }

        if (strlen($inputDigits) === 4) {
            return strlen($storedDigits) >= 4 && str_ends_with($storedDigits, $inputDigits);
        }

        return hash_equals(
            $this->normalizePhoneDigits($storedDigits),
            $this->normalizePhoneDigits($inputDigits)
        );
    }

    private function normalizePhoneDigits(string $digits): string
    {
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    private function maskName(?string $name): string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return '-';
        }

        $words = preg_split('/\s+/', $trimmed) ?: [];

        return implode(' ', array_map(function (string $word): string {
            $len = mb_strlen($word, 'UTF-8');
            if ($len <= 1) {
                return $word;
            }

            return mb_substr($word, 0, 1, 'UTF-8').str_repeat('*', min($len - 1, 4));
        }, $words));
    }

    private function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return '-';
        }

        if (strlen($digits) <= 4) {
            return str_repeat('•', strlen($digits));
        }

        return str_repeat('•', max(strlen($digits) - 4, 4)).substr($digits, -4);
    }

    private function buildCommitteeWaUrl(array $orgProfile, string $code, string $module = 'zakat'): ?string
    {
        $raw = (string) ($orgProfile['whatsapp_committee'] ?? '');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        $digits = $this->normalizePhoneDigits($digits);
        $mosqueName = $orgProfile['mosque_name'] ?? 'Masjid Ar-Ridlo';
        $subject = $module === 'qurban' ? 'pendaftaran qurban' : 'zakat/donasi';
        $message = "Assalamu'alaikum Panitia {$mosqueName}.\n"
            ."Saya ingin menanyakan status {$subject} saya dengan kode {$code}.";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    private function activePeriod(): ?Period
    {
        return Period::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();
    }

    private function loadPublicSettings(): array
    {
        return AppSetting::query()
            ->whereIn('key', ['org_profile', 'public_board', 'self_service', 'payment_qris', 'qurban_payment_qris'])
            ->pluck('value', 'key')
            ->all();
    }
}