<?php

namespace App\Http\Controllers;

use App\Services\Referral\MemberJoinService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The 5 USDT demo activation: pays from the demo balance and enters Circle 1. The request carries no amount, sponsor or position:
 * the server decides all of them.
 */
class CircleJoinController extends Controller
{
    public function __invoke(Request $request, MemberJoinService $joins): RedirectResponse
    {
        try {
            $joins->activate($request->user());
        } catch (DomainException $e) {
            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('circles.show', 1)->with('success', __('Your ID is active and in Circle 1. 5 demo USDT were deducted. No real USDT was used.'));
    }
}
