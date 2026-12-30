<?php

namespace App\Http\Middleware;

use App\Enums\PeriodType;
use App\Enums\VerificationStatus;
use App\Http\Controllers\AppSettingController;
use App\Models\AppSetting;
use App\Models\Period;
use App\Models\QurbanAnimal;
use App\Models\TakjilDonation;
use App\Models\ZakatTransaction;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'submitted_reference' => fn () => $request->session()->get('submitted_reference'),
            ],
            'navCounts' => fn () => $this->pendingNavCounts($request),
            'branding' => fn () => AppSetting::branding(),
            'activePeriod' => fn () => $this->activePeriodSummary($request),
            'periodMode' => fn () => $this->resolveActivePeriod($request)?->type?->value ?? 'off_season',
            'canAccessQurban' => fn () => $request->user()?->can('viewAny', QurbanAnimal::class) ?? false,
            'canAccessArchive' => fn () => AppSettingController::canUserAccessArchive($request->user()),
        ];
    }

    private function resolveActivePeriod(Request $request): ?Period
    {
        if (! $request->attributes->get('_remas_active_period_resolved', false)) {
            $period = Period::query()
                ->where('is_active', true)
                ->orderByDesc('id')
                ->first(['id', 'name', 'type']);

            $request->attributes->set('_remas_active_period', $period);
            $request->attributes->set('_remas_active_period_resolved', true);
        }

        return $request->attributes->get('_remas_active_period');
    }

    private function activePeriodSummary(Request $request): ?array
    {
        $period = $this->resolveActivePeriod($request);

        if (! $period) {
            return null;
        }

        return [
            'id' => $period->id,
            'name' => $period->name,
            'type' => $period->type?->value,
            'type_label' => $period->type?->label(),
        ];
    }

    private function pendingNavCounts(Request $request): array
    {
        if (! $request->user()) {
            return ['zakat_pending' => 0, 'takjil_pending' => 0];
        }

        $activePeriod = $this->resolveActivePeriod($request);
        if (! $activePeriod || $activePeriod->type !== PeriodType::Ramadan) {
            return ['zakat_pending' => 0, 'takjil_pending' => 0];
        }

        return [
            'zakat_pending' => ZakatTransaction::query()
                ->where('period_id', $activePeriod->id)
                ->where('status', VerificationStatus::Pending)
                ->count(),
            'takjil_pending' => TakjilDonation::query()
                ->where('period_id', $activePeriod->id)
                ->where('status', VerificationStatus::Pending)
                ->count(),
        ];
    }
}