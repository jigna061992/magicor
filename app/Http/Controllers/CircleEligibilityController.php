<?php

namespace App\Http\Controllers;

use App\Services\Circle\CircleIncomeReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The member's own Circle 1 to 15 eligibility: direct referral, held and released income. Read only. SIMULATION ONLY.
 */
class CircleEligibilityController extends Controller
{
    public function __invoke(Request $request, CircleIncomeReportService $reports): View
    {
        return view('circle-eligibility.index', [
            'eligibility' => $reports->memberCircles($request->user()),
        ]);
    }
}
