<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $request->user()->fill(['name' => $data['name'], 'email' => $data['email'] ?? null]);
        // Not mass assignable (see User): phone, and the wallet address only while none is saved (it is permanent once set)
        $request->user()->forceFill(['phone' => $data['phone'] ?? null]);
        if ($request->user()->wallet_address === null && ($data['wallet_address'] ?? null) !== null) {
            $request->user()->forceFill(['wallet_address' => $data['wallet_address']]);
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Sponsor links are permanent, so a member who sponsored others stays.
        if ($user->referrals()->exists()) {
            throw ValidationException::withMessages([
                'password' => __('This account has sponsored other members and cannot be deleted.'),
            ])->errorBag('userDeletion');
        }

        // Ledger entries are permanent too.
        if ($user->circleMemberships()->exists() || DemoLedgerEntry::where('source_user_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'password' => __('This account has demo history and cannot be deleted.'),
            ])->errorBag('userDeletion');
        }

        DemoAccount::where('user_id', $user->id)->delete();   // only empty accounts can get here

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
