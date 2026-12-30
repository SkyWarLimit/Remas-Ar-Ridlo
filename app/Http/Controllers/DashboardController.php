<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Models\Period;
use App\Models\TakjilDonation;
use App\Models\ZakatTransaction;
use App\Services\ZakatService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ZakatService $zakatService): Response
    {
        $activePeriod = Period::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        $summary = $activePeriod ? $zakatService->getPublicBoardSummary($activePeriod, 5) : null;

        $pendingZakatCount = $activePeriod
            ? ZakatTransaction::query()
                ->where('period_id', $activePeriod->id)
                ->where('status', VerificationStatus::Pending)
                ->count()
            : 0;

        $pendingTakjilCount = $activePeriod
            ? TakjilDonation::query()
                ->where('period_id', $activePeriod->id)
                ->where('status', VerificationStatus::Pending)
                ->count()
            : 0;

        $verifiedTakjilCount = $activePeriod
            ? TakjilDonation::query()
                ->where('period_id', $activePeriod->id)
                ->where('status', VerificationStatus::Verified)
                ->count()
            : 0;

        return Inertia::render('Dashboard', [
            'period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'name' => $activePeriod->name,
                'settings' => $activePeriod->settings,
            ] : null,
            'kpis' => [
                'total_rice_kg' => $summary['total_rice_kg'] ?? 0.0,
                'total_cash_amount' => $summary['total_cash_amount'] ?? 0,
                'total_fitrah_jiwa' => $summary['total_fitrah_jiwa'] ?? 0,
                'verified_zakat_count' => $summary['total_transactions'] ?? 0,
                'pending_zakat_count' => $pendingZakatCount,
                'pending_takjil_count' => $pendingTakjilCount,
                'verified_takjil_count' => $verifiedTakjilCount,
            ],
            'recentZakat' => $summary['recent'] ?? [],
            'userRole' => $request->user()->role?->value ?? 'operator',
        ]);
    }
}