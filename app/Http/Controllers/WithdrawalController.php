<?php

namespace App\Http\Controllers;

use App\Http\Requests\WithdrawalRequest;
use App\Models\Withdrawal;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\WithdrawableIncomeService;
use App\Services\Wallet\WithdrawalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Demo withdrawal page: the member's income, the 5% and 10% that a withdrawal takes, and what remains. SIMULATION ONLY.
 */
class WithdrawalController extends Controller
{
    public function index(Request $request, DemoWalletService $wallets, \App\Services\Wallet\IncomeSourceService $sources, WithdrawableIncomeService $income, WithdrawalService $withdrawals): View
    {
        $summary = $income->summary($request->user());

        return view('withdrawals.index', [
            'wallet' => $wallets->summary($request->user()),
            'sources' => $sources->forMember($request->user()),
            'income' => $summary,
            'quote' => $withdrawals->quote($summary),
            'withdrawals' => Withdrawal::where('user_id', $request->user()->id)->latest('id')->paginate(DemoWalletService::PER_PAGE),
        ]);
    }

    public function store(WithdrawalRequest $request, WithdrawalService $withdrawals): RedirectResponse
    {
        try {
            $withdrawal = $withdrawals->withdraw($request->user(), number_format((float) $request->validated('amount'), 2, '.', ''));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('withdrawals.index')->with('success', __(':ref: :net demo USDT withdrawn to you, :club to the Club Fund, :company to the Company Account, :activation to your Activation Fund. Demo only: nothing was sent.', [
            'ref' => $withdrawal->reference(), 'net' => $withdrawal->net_amount, 'club' => $withdrawal->club_share, 'company' => $withdrawal->company_fee, 'activation' => $withdrawal->activation_share,
        ]));
    }
}
