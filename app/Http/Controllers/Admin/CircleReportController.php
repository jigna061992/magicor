<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlacementFilterRequest;
use App\Models\CirclePlacementEvent;
use App\Services\Circle\CirclePlacementReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Circle totals, placement audit and upgrades of the whole platform. View only.
 */
class CircleReportController extends Controller
{
    public function __construct(private readonly CirclePlacementReportService $reports)
    {
    }

    public function index(): View
    {
        return view('admin.reports.index', ['totals' => $this->reports->totals()]);
    }

    public function placements(PlacementFilterRequest $request): View
    {
        return view('admin.reports.placements', [
            'placements' => $this->reports->placements($request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    public function placement(CirclePlacementEvent $event): View
    {
        return view('admin.reports.placement', $this->reports->details($event));
    }

    public function upgrades(Request $request): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return view('admin.reports.upgrades', [
            'upgrades' => $this->reports->upgrades(search: $search),
            'progress' => $this->reports->upgradesInProgress(),
            'search' => $search,
        ]);
    }
}
