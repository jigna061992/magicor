<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentIndexRequest;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\PaymentRequest;
use App\Services\Payment\PaymentApprovalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin review of manual USDT payments: check the transaction on the explorer, then approve or reject.
 * The member, amount and circle are read from the saved payment, never from the request.
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentApprovalService $payments)
    {
    }

    public function index(PaymentIndexRequest $request): View
    {
        $filters = $request->validated();

        // The first visit shows what needs action: payments waiting for approval.
        if (! $request->has('status') && ! $request->has('search')) {
            $filters['status'] = 'pending';
        }

        return view('admin.payments.index', [
            'payments' => $this->payments->paginate($filters),
            'counts' => $this->payments->counts(),
            'filters' => $filters,
            'wallet' => (string) config('magicor.payment.wallet_address'),
            'explorer' => (string) config('magicor.payment.explorer_tx_url'),
            'network' => config('magicor.payment.network'),
        ]);
    }

    public function approve(Request $request, PaymentRequest $payment): RedirectResponse
    {
        try {
            $payment = $this->payments->approve($payment, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':ref approved. :name is now active in Circle 1.', ['ref' => $payment->reference(), 'name' => $payment->user->name]));
    }

    public function reject(RejectPaymentRequest $request, PaymentRequest $payment): RedirectResponse
    {
        try {
            $payment = $this->payments->reject($payment, $request->user(), $request->validated('rejection_reason'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':ref rejected. The member can submit the correct details.', ['ref' => $payment->reference()]));
    }
}
