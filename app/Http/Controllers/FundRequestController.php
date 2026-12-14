<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitFundRequest;
use App\Models\FundRequest;
use App\Services\Circle\CircleIncomeReportService;
use App\Services\Wallet\FundTransferService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A member asks the admin for a demo fund (a leader may ask for a lot, to activate the team's IDs). The fund arrives in the
 * member's Activation Fund. SIMULATION ONLY.
 */
class FundRequestController extends Controller
{
    public function index(Request $request, CircleIncomeReportService $reports): View
    {
        $member = $request->user();

        return view('fund-requests.index', [
            'fund' => $reports->activationFund($member),
            'requests' => FundRequest::where('user_id', $member->id)->with('reviewer:id,name')->latest('id')->paginate(FundTransferService::PER_PAGE),
            'pending' => FundRequest::where('user_id', $member->id)->where('status', 'pending')->exists(),
        ]);
    }

    public function store(SubmitFundRequest $request, FundTransferService $funds): RedirectResponse
    {
        try {
            $fund = $funds->request($request->user(), number_format((float) $request->validated('amount'), 2, '.', ''), $request->validated('note'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('fund-requests.index')->with('success', __(':ref sent. When the admin approves it, the demo fund arrives in your Activation Fund.', ['ref' => $fund->reference()]));
    }
}
