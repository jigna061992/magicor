<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\SubmitPaymentRequest;
use App\Models\PaymentRequest;
use App\Services\Referral\MemberJoinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Manual USDT payment for activating Circle 1: the member pays the company wallet (QR code or address), then submits the
 * transaction details for the admin to approve. The amount, circle and wallet come from the server, never from the request.
 */
class ActivationPaymentController extends Controller
{
    public function create(Request $request, MemberJoinService $joins): View
    {
        $member = $request->user();
        $address = (string) config('magicor.payment.wallet_address');

        $latest = PaymentRequest::where('user_id', $member->id)->latest('id')->first();

        return view('payments.activation', [
            'address' => $address,
            'network' => config('magicor.payment.network'),
            'demo' => (bool) config('magicor.payment.demo'),
            'amount' => $this->amount(),
            'qr' => $address !== '' ? $this->qrSvg($address) : null,
            // Why this member cannot pay now (already active, sponsor not joined, ...). The balance is not relevant here.
            'obstacle' => $joins->joinObstacle($member, checkBalance: false),
            'latest' => $latest,
            'pending' => $latest?->status === PaymentStatus::Pending,
        ]);
    }

    public function store(SubmitPaymentRequest $request, MemberJoinService $joins): RedirectResponse
    {
        $member = $request->user();

        if ((string) config('magicor.payment.wallet_address') === '') {
            return back()->with('error', __('Payments are not open yet. Please try again later.'));
        }

        if ($obstacle = $joins->joinObstacle($member, checkBalance: false)) {
            return redirect()->route('dashboard')->with('error', $obstacle);
        }

        if (PaymentRequest::where('user_id', $member->id)->where('status', PaymentStatus::Pending)->exists()) {
            return back()->with('error', __('You already have a payment waiting for approval.'));
        }

        PaymentRequest::create([
            'user_id' => $member->id,
            'circle_level' => 1,
            'amount' => $this->amount(),
            'tx_hash' => $request->validated('tx_hash'),
            'sender_wallet' => $request->validated('sender_wallet'),
            'note' => $request->validated('note'),
            'status' => PaymentStatus::Pending,
        ]);

        // Next step: notify the admin here (database notification or mail).

        return redirect()->route('payments.create')->with('success', __('Payment details submitted. The admin will check your payment and activate your ID.'));
    }

    private function amount(): float
    {
        return (float) config('magicor.circle_amounts.0');
    }

    /**
     * Inline SVG of the QR code, or null while the QR package is not installed (the address is still shown).
     */
    private function qrSvg(string $address): ?string
    {
        if (! class_exists(QrCode::class)) {
            return null;
        }

        $svg = (string) QrCode::format('svg')->size(240)->margin(0)->errorCorrection('M')->generate($address);

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}