<?php

namespace App\Http\Controllers\Admin;

use App\Services\Incentive\CompanyShareService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\LedgerFilterRequest;
use App\Services\Wallet\CompanyAccountService;
use Illuminate\View\View;

class CompanyAccountController extends Controller
{
    public function __invoke(LedgerFilterRequest $request, CompanyAccountService $company): View
    {
        return view('admin.company', [
            'balance' => $company->balance(),
            'systems' => $company->systemBalances(),
            'entries' => $company->ledger($request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    /** Move the company's share of the Club Fund by hand. */
    public function moveShare(CompanyShareService $share): RedirectResponse
    {
        try {
            $run = $share->distribute();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':amount demo USDT moved to the Company Account.', ['amount' => number_format((float) $run->paid_total, 2)]));
    }
}
