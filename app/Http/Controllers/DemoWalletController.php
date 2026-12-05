<?php

namespace App\Http\Controllers;

use App\Http\Requests\LedgerFilterRequest;
use App\Services\Wallet\DemoWalletService;
use Illuminate\View\View;

/**
 * The signed-in member's own demo wallet. View only.
 */
class DemoWalletController extends Controller
{
    public function __invoke(LedgerFilterRequest $request, DemoWalletService $wallets): View
    {
        $user = $request->user();

        return view('wallet.index', [
            'summary' => $wallets->summary($user),
            'entries' => $wallets->history($user, $request->validated()),
            'filters' => $request->validated(),
        ]);
    }
}
