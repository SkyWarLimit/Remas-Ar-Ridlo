<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMedium;
use App\Enums\VerificationStatus;
use App\Enums\ZakatCategory;
use App\Http\Requests\StoreTakjilDonationRequest;
use App\Http\Requests\StoreZakatTransactionRequest;
use App\Models\AppSetting;
use App\Models\Event;
use App\Models\Period;
use App\Models\RoutineSchedule;
use App\Models\ZakatTransaction;
use App\Services\TakjilService;
use App\Services\ZakatService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly ZakatService $zakatService,
        private readonly TakjilService $takjilService
    ) {}

    public function home(): Response
    {
        $activePeriod = $this->activePeriod();
        $settings = $this->loadPublicSettings();
        $boardEnabled = (bool) data_get($settings, 'public_board.enabled', true);

        return Inertia::render('Public/Home', [
            'orgProfile' => $settings['org_profile'] ?? [],
            'selfService' => $settings['self_service'] ?? [
                'zakat_enabled' => true,
                'zakat_rice_enabled' => true,
                'takjil_enabled' => true,
            ],
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'start_date' => $activePeriod->start_date?->toDateString(),
                'end_date' => $activePeriod->end_date?->toDateString(),
                'settings' => $activePeriod->settings,
            ] : null,
            'board' => ($activePeriod && $boardEnabled)
                ? $this->zakatService->getPublicBoardSummary($activePeriod)
                : null,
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

        if (! $activePeriod || ! $boardEnabled) {
            return response()->json(['enabled' => false, 'data' => null]);
        }

        return response()->json([
            'enabled' => true,
            'data' => $this->zakatService->getPublicBoardSummary($activePeriod),
        ]);
    }

    public function createZakat(): Response
    {
        $activePeriod = $this->activePeriod();
        $settings = $this->loadPublicSettings();
        $qris = $settings['payment_qris'] ?? [];
        $qrisPath = $qris['qris_image_path'] ?? null;

        return Inertia::render('Public/ZakatForm', [
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'settings' => $activePeriod->settings,
            ] : null,
            'enabled' => (bool) data_get($settings, 'self_service.zakat_enabled', true),
            'riceEnabled' => (bool) data_get($settings, 'self_service.zakat_rice_enabled', true),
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
        $settings = $this->loadPublicSettings();

        return Inertia::render('Public/TakjilCalendar', [
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'start_date' => $activePeriod->start_date?->toDateString(),
            ] : null,
            'calendar' => $activePeriod ? $this->takjilService->getPublicCalendar($activePeriod) : null,
            'enabled' => (bool) data_get($settings, 'self_service.takjil_enabled', true),
            'orgProfile' => $settings['org_profile'] ?? [],
        ]);
    }

    public function storeTakjil(StoreTakjilDonationRequest $request): RedirectResponse
    {
        try {
            $donation = $this->takjilService->submitSelfService($request->validated());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->withErrors(['form' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('public.takjil.index')
            ->with('success', "Pendaftaran takjil hari ke-{$donation->ramadan_day} berhasil dikirim dan menunggu verifikasi panitia.");
    }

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
            ->whereIn('key', ['org_profile', 'public_board', 'self_service', 'payment_qris'])
            ->pluck('value', 'key')
            ->all();
    }
}