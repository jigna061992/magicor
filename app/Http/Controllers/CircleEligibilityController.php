<?php

namespace App\Http\Controllers;

use App\Services\Circle\CircleEligibilityService;
use App\Services\Circle\CircleIncomeReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The member's own Circle Eligibility page. View only.
 */
class CircleEligibilityController extends Controller
{
    public function __invoke(Request $request, CircleIncomeReportService $reports, CircleEligibilityService $eligibility): View
    {
        return view('circle-eligibility', [
            'rows' => $reports->memberCircles($request->user()),
            'directs' => $eligibility->directCount($request->user()),
        ]);
    }
}
