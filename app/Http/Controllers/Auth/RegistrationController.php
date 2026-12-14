<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegistrationService;
use App\Services\Referral\ReferralCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * Referral links look like /register?ref=MAG-8KX92Q. The code is checked here and again on submit.
     */
    public function create(Request $request, ReferralCodeService $codes): View
    {
        $ref = $request->query('ref');
        $ref = is_string($ref) ? strtoupper(trim(substr($ref, 0, 32))) : '';

        return view('auth.member', [
            'registering' => true,
            'referralCode' => $ref,
            'sponsorFound' => $codes->findSponsor($ref) !== null,
        ]);
    }

    public function store(RegisterRequest $request, RegistrationService $registrations): RedirectResponse
    {
        // Client 2026-12-11: the form asks only for a username; it is also saved as the member's name
        $data = $request->safe()->only(['username', 'email', 'phone', 'password', 'wallet_address', 'referral_code']);
        $member = $registrations->register($data + ['name' => $data['username']]);

        Auth::login($member);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('Your account is ready. Activate your ID to enter Circle 1.'));
    }
}
