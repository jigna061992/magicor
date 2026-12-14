<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveFundRequest;
use App\Http\Requests\Admin\GiveFundRequest;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\FundRequest;
use App\Services\Wallet\FundTransferService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin side of the demo funds: give a fund to a member's Activation Fund, or approve (with the same or another amount) or
 * reject a member's request. The member and the request come from the saved row or the lookup, never from a trusted field.
 */
class FundTransferController extends Controller
{
    public function __construct(private readonly FundTransferService $funds)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
        ]);

        // The first visit shows what needs action: requests waiting for approval.
        if (! $request->has('status') && ! $request->has('search')) {
            $filters['status'] = 'pending';
        }

        return view('admin.fund-transfers.index', [
            'funds' => $this->funds->paginate($filters),
            'counts' => $this->funds->counts(),
            'filters' => $filters,
        ]);
    }

    public function give(GiveFundRequest $request): RedirectResponse
    {
        $recipient = $this->funds->findRecipient($request->validated('member'));

        if (! $recipient) {
            return back()->withInput()->withErrors(['member' => __('No activated, active member was found. Enter the member ID, username or email.')]);
        }

        try {
            $fund = $this->funds->give($request->user(), $recipient, number_format((float) $request->validated('amount'), 2, '.', ''), $request->validated('note'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':ref: :amount demo USDT given to :name (ID :id). It is in their Activation Fund now.', ['ref' => $fund->reference(), 'amount' => number_format((float) $fund->amount, 2), 'name' => $recipient->name, 'id' => $recipient->id]));
    }

    public function approve(ApproveFundRequest $request, FundRequest $fund): RedirectResponse
    {
        try {
            $fund = $this->funds->approve($fund, $request->user(), number_format((float) $request->validated('amount'), 2, '.', ''));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':ref approved: :amount demo USDT to the Activation Fund of :name.', ['ref' => $fund->reference(), 'amount' => number_format((float) $fund->amount, 2), 'name' => $fund->user->name]));
    }

    public function reject(RejectPaymentRequest $request, FundRequest $fund): RedirectResponse
    {
        try {
            $fund = $this->funds->reject($fund, $request->user(), $request->validated('rejection_reason'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':ref rejected. The member can see the reason.', ['ref' => $fund->reference()]));
    }
}
