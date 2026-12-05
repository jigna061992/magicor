<?php

namespace App\Http\Controllers;

use App\Services\Incentive\ValueBackBonusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValueBackBonusController extends Controller
{
    public function __invoke(Request $request, ValueBackBonusService $bonus): View
    {
        return view('incentives.value-back', [
            'overview' => $bonus->memberOverview($request->user()),
            'payouts' => $bonus->memberPayouts($request->user()),
        ]);
    }
}
