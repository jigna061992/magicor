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
    public function __invoke(Request $request, \App\Services\Wallet\WithdrawableIncomeService $income, CircleEligibilityService $eligibility): View
    {
        // Client 2026-12-11: circle income waits in the Main Wallet until the member has N activated directs (see WithdrawableIncomeService)
        return view('circle-eligibility', [
            'rows' => $income->circles($request->user()),
            'directs' => $eligibility->directCount($request->user()),
        ]);
    }
}
