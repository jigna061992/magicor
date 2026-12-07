<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LedgerFilterRequest;
use App\Services\Incentive\ClubFundService;
use App\Services\Wallet\FundFlowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The platform's whole demo ledger, and the Club Fund.
 */
class FundController extends Controller
{
    public function __construct(private readonly FundFlowService $funds)
    {
    }

    public function ledger(LedgerFilterRequest $request): View
    {
        return view('admin.funds.ledger', [
            'summary' => $this->funds->platformSummary(),
            'entries' => $this->funds->ledger($request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    public function club(LedgerFilterRequest $request, ClubFundService $club): View
    {
        return view('admin.funds.club', [
            'summary' => $this->funds->platformSummary(),
            'club' => $club->overview(),
            'entries' => $this->funds->clubFund(filters: $request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    /** Every share of the Club Fund that is due, in one click. */
    public function distribute(Request $request, ClubFundService $club): RedirectResponse
    {
        // Optional (client 2026-12-07): distribute less than the new money, e.g. 400 of 500. The rest waits for the next run.
        $amount = $request->validate(['amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999']])['amount'] ?? null;
        $result = $club->distributeDue($amount === null ? null : bcadd((string) $amount, '0', 2));

        if ($result['failed']) {
            return back()->with('error', __('Failed, nothing was paid: :names. The reason is in the list of its runs. Paid by the others: :amount demo USDT.', ['names' => implode(', ', $result['failed']), 'amount' => $result['paid']]));
        }

        return $result['done']
            ? back()->with('success', __('Distributed: :names. Paid: :amount demo USDT.', ['names' => implode(', ', $result['done']), 'amount' => $result['paid']]))
            : back()->with('info', __('Nothing is due. Every share has been distributed for its last complete period, or is switched off.'));
    }

    public function export(LedgerFilterRequest $request): StreamedResponse
    {
        $filters = $request->validated();

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads the names as UTF-8
            foreach ($this->funds->csvRows($filters) as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'magicor-simulation-ledger-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
