<?php

namespace App\Http\Controllers;

use App\Services\Incentive\DirectReferralIncentiveService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralIncentiveController extends Controller
{
    public function __invoke(Request $request, DirectReferralIncentiveService $incentive): View
    {
        return view('incentives.referral', [
            'overview' => $incentive->memberOverview($request->user()),
            'payouts' => $incentive->memberPayouts($request->user()),
        ]);
    }
}
