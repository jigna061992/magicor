<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON about the signed-in member only.
 */
class AccountController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('sponsor:id,name,referral_code');

        return response()->json([
            'id' => $user->id,
            'display_name' => $user->name,
            'email' => $user->email,
            'referral_code' => $user->referral_code,
            'role' => $user->role->value,
            'status' => $user->is_active ? 'active' : 'inactive',
            'activation_status' => $user->activation_status->value,
            'activated_at' => $user->activated_at?->toIso8601String(),
            'sponsor' => $user->sponsor ? [
                'display_name' => $user->sponsor->name,
                'referral_code' => $user->sponsor->referral_code,
            ] : null,
            'registered_at' => $user->created_at?->toIso8601String(),
        ]);
    }

    public function referrals(Request $request): JsonResponse
    {
        $page = $request->user()->referrals()->latest('id')->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn (User $member) => [
                'referral_code' => $member->referral_code,
                'display_name' => $member->name,
                'id' => $member->id,
                'email' => $member->email,
                'activation_status' => $member->activation_status->value,
                'activated_at' => $member->activated_at?->toIso8601String(),
                'registered_at' => $member->created_at?->toIso8601String(),
            ]),
            'total' => $page->total(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ]);
    }
}
