<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardChartService;
use App\Services\DashboardStatsService;
use App\Services\Wallet\FundFlowService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStatsService $stats, DashboardChartService $charts, FundFlowService $funds): View
    {
        return view('admin.dashboard', [
            'cards' => $charts->cards(),
            'funds' => $funds->platformSummary(),
            'recentUsers' => $stats->recentUsers(),
            'events' => $stats->recentEvents(),
        ]);
    }
}
