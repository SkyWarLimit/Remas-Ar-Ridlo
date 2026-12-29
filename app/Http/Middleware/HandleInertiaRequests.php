<?php

namespace App\Http\Middleware;

use App\Enums\VerificationStatus;
use App\Models\Period;
use App\Models\TakjilDonation;
use App\Models\ZakatTransaction;
use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\AppSetting; // <-- tambahkan baris ini

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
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
        ];
    }

    private function pendingNavCounts(Request $request): array
    {
        if (! $request->user()) {
            return ['zakat_pending' => 0, 'takjil_pending' => 0];
        }

        $activePeriodId = Period::query()->where('is_active', true)->orderByDesc('id')->value('id');
        if (! $activePeriodId) {
            return ['zakat_pending' => 0, 'takjil_pending' => 0];
        }

        return [
            'zakat_pending' => ZakatTransaction::query()
                ->where('period_id', $activePeriodId)
                ->where('status', VerificationStatus::Pending)
                ->count(),
            'takjil_pending' => TakjilDonation::query()
                ->where('period_id', $activePeriodId)
                ->where('status', VerificationStatus::Pending)
                ->count(),
        ];
    }
}