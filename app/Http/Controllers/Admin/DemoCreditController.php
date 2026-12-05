<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Wallet\DemoCreditService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DemoCreditController extends Controller
{
    public function __invoke(User $user, DemoCreditService $credits): RedirectResponse
    {
        Gate::authorize('updateStatus', $user);

        try {
            $added = $credits->topUp($user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':amount demo credits added for :name.', ['amount' => number_format($added, 2), 'name' => $user->name]));
    }
}
