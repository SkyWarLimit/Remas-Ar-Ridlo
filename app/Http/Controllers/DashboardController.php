<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Models\Event;
use App\Models\Period;
use App\Models\QurbanSubmission;
use App\Models\RoutineSchedule;
use App\Models\TakjilDonation;
use App\Models\ZakatTransaction;
use App\Services\QurbanService;
use App\Services\ZakatService;
use BackedEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        ZakatService $zakatService,
        QurbanService $qurbanService
    ): Response {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $activePeriod = Period::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        $activePeriodType = $activePeriod?->type instanceof BackedEnum
            ? $activePeriod->type->value
            : $activePeriod?->type;

        $showZakatTakjil = $isAdmin || $activePeriodType === 'ramadan';
        $showQurban = $isAdmin || $activePeriodType === 'idul_adha';

        // Tentukan periode sumber untuk Zakat & Takjil
        $zakatPeriod = null;
        if ($showZakatTakjil) {
            if ($activePeriodType === 'ramadan') {
                $zakatPeriod = $activePeriod;
            } elseif ($isAdmin) {
                $zakatPeriod = Period::query()
                    ->where('type', 'ramadan')
                    ->orderByDesc('id')
                    ->first();
            }
        }

        // Tentukan periode sumber untuk Qurban
        $qurbanPeriod = null;
        if ($showQurban) {
            if ($activePeriodType === 'idul_adha') {
                $qurbanPeriod = $activePeriod;
            } elseif ($isAdmin) {
                $qurbanPeriod = Period::query()
                    ->where('type', 'idul_adha')
                    ->orderByDesc('id')
                    ->first();
            }
        }

        // Ringkasan Zakat & Takjil
        $zakatKpis = null;
        $recentZakat = [];

        if ($zakatPeriod) {
            $summary = $zakatService->getPublicBoardSummary($zakatPeriod, 5);

            $zakatKpis = [
                'total_rice_kg' => $summary['total_rice_kg'] ?? 0.0,
                'total_cash_amount' => $summary['total_cash_amount'] ?? 0,
                'total_fitrah_jiwa' => $summary['total_fitrah_jiwa'] ?? 0,
                'verified_zakat_count' => $summary['total_transactions'] ?? 0,
                'pending_zakat_count' => ZakatTransaction::query()
                    ->where('period_id', $zakatPeriod->id)
                    ->where('status', VerificationStatus::Pending)
                    ->count(),
                'pending_takjil_count' => TakjilDonation::query()
                    ->where('period_id', $zakatPeriod->id)
                    ->where('status', VerificationStatus::Pending)
                    ->count(),
                'verified_takjil_count' => TakjilDonation::query()
                    ->where('period_id', $zakatPeriod->id)
                    ->where('status', VerificationStatus::Verified)
                    ->count(),
            ];

            $recentZakat = $summary['recent'] ?? [];
        }

        // Ringkasan Qurban
        $qurbanKpis = null;

        if ($qurbanPeriod) {
            $qurbanSummary = $qurbanService->buildPeriodSummary($qurbanPeriod->id);
            $qurbanKpis = [
                ...$qurbanSummary,
                'pending_submissions_count' => QurbanSubmission::query()
                    ->where('period_id', $qurbanPeriod->id)
                    ->where('status', VerificationStatus::Pending)
                    ->count(),
            ];
        }

        // Preview Jadwal Rutin (utamakan mendatang, fallback ke terbaru)
        $upcomingSchedulesQuery = RoutineSchedule::query()
            ->select(['id', 'schedule_type', 'event_date', 'start_time', 'speaker_name', 'topic', 'location', 'status'])
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->limit(4)
            ->get();

        if ($upcomingSchedulesQuery->isEmpty()) {
            $upcomingSchedulesQuery = RoutineSchedule::query()
                ->select(['id', 'schedule_type', 'event_date', 'start_time', 'speaker_name', 'topic', 'location', 'status'])
                ->orderByDesc('event_date')
                ->limit(4)
                ->get();
        }

        $upcomingSchedules = $upcomingSchedulesQuery->map(function (RoutineSchedule $item): array {
            $typeVal = $item->schedule_type instanceof BackedEnum ? $item->schedule_type->value : (string) $item->schedule_type;
            $statusVal = $item->status instanceof BackedEnum ? $item->status->value : (string) $item->status;

            return [
                'id' => $item->id,
                'schedule_type' => $typeVal,
                'event_date' => $item->event_date?->toDateString(),
                'start_time' => $item->start_time,
                'speaker_name' => $item->speaker_name,
                'topic' => $item->topic,
                'location' => $item->location,
                'status' => $statusVal,
            ];
        })->values()->all();

        // Preview Event (utamakan mendatang, fallback ke terbaru)
        $upcomingEventsQuery = Event::query()
            ->select(['id', 'title', 'event_category', 'start_date', 'end_date', 'location', 'status'])
            ->whereDate('start_date', '>=', today())
            ->orderBy('start_date')
            ->limit(4)
            ->get();

        if ($upcomingEventsQuery->isEmpty()) {
            $upcomingEventsQuery = Event::query()
                ->select(['id', 'title', 'event_category', 'start_date', 'end_date', 'location', 'status'])
                ->orderByDesc('start_date')
                ->limit(4)
                ->get();
        }

        $upcomingEvents = $upcomingEventsQuery->map(function (Event $item): array {
            $categoryVal = $item->event_category instanceof BackedEnum ? $item->event_category->value : (string) $item->event_category;
            $statusVal = $item->status instanceof BackedEnum ? $item->status->value : (string) $item->status;

            return [
                'id' => $item->id,
                'title' => $item->title,
                'event_category' => $categoryVal,
                'start_date' => $item->start_date?->toDateString(),
                'end_date' => $item->end_date?->toDateString(),
                'location' => $item->location,
                'status' => $statusVal,
            ];
        })->values()->all();

        $userRole = $user->role instanceof BackedEnum
            ? $user->role->value
            : (is_string($user->role) ? $user->role : null);

        return Inertia::render('Dashboard', [
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'type' => $activePeriodType,
                'settings' => $activePeriod->settings,
            ] : null,
            'visibility' => [
                'show_zakat_takjil' => $showZakatTakjil,
                'show_qurban' => $showQurban,
                'show_agenda' => true,
            ],
            'zakatPeriod' => $zakatPeriod ? [
                'id' => $zakatPeriod->id,
                'name' => $zakatPeriod->name,
                'is_active' => (bool) $zakatPeriod->is_active,
            ] : null,
            'qurbanPeriod' => $qurbanPeriod ? [
                'id' => $qurbanPeriod->id,
                'name' => $qurbanPeriod->name,
                'is_active' => (bool) $qurbanPeriod->is_active,
            ] : null,
            // Kompatibilitas dengan props kpis lama
            'kpis' => $zakatKpis ?? [
                'total_rice_kg' => 0.0,
                'total_cash_amount' => 0,
                'total_fitrah_jiwa' => 0,
                'verified_zakat_count' => 0,
                'pending_zakat_count' => 0,
                'pending_takjil_count' => 0,
                'verified_takjil_count' => 0,
            ],
            'zakatKpis' => $zakatKpis,
            'qurbanKpis' => $qurbanKpis,
            'recentZakat' => $recentZakat,
            'upcomingSchedules' => $upcomingSchedules,
            'upcomingEvents' => $upcomingEvents,
            'userRole' => $userRole,
        ]);
    }
}