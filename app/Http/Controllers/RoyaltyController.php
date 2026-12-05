<?php

namespace App\Http\Controllers;

use App\Services\Incentive\RoyaltyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoyaltyController extends Controller
{
    public function __invoke(Request $request, RoyaltyService $royalty): View
    {
        return view('incentives.royalty', [
            'overview' => $royalty->memberOverview($request->user()),
            'payouts' => $royalty->memberPayouts($request->user()),
        ]);
    }
}
