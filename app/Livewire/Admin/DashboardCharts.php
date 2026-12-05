<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\Admin\DashboardChartService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The three charts of the admin dashboard with their period. VIEW ONLY, SIMULATION ONLY.
 */
class DashboardCharts extends Component
{
    public const GROWTH_DAYS = [7, 30, 90];

    public string $days = '30';

    public string $income = 'all';

    public string $activity = 'month';

    /** Also runs when a period is changed, not only when the page is opened. */
    public function boot(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function render(DashboardChartService $charts): View
    {
        // An unknown period sent by hand becomes the default.
        $this->days = in_array((int) $this->days, self::GROWTH_DAYS, true) ? (string) (int) $this->days : '30';

        return view('livewire.admin.dashboard-charts', [
            'growth' => $charts->joiningGrowth((int) $this->days),
            'distribution' => $charts->incomeDistribution($this->income === 'month'),
            'circles' => $charts->circleActivity($this->activity === 'month'),
        ]);
    }
}
