<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ActivateIdRequest;
use App\Http\Requests\LedgerFilterRequest;
use App\Models\User;
use App\Services\Circle\CircleIncomeReportService;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\DemoCreditService;
use App\Services\Wallet\DemoWalletService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A member's own Activation Fund: what came in, what was used, and activating an ID with it. SIMULATION ONLY.
 */
class ActivationFundController extends Controller
{
    public function index(LedgerFilterRequest $request, CircleIncomeReportService $reports, DemoWalletService $wallets, DemoCreditService $credits): View
    {
        $member = $request->user();

        return view('activation-fund.index', [
            'fund' => $reports->activationFund($member),
            'walletBalance' => $wallets->balance($wallets->wallet($member)),
            'amount' => $credits->activationAmount(),
            'entries' => $reports->activationHistory($member, $request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    /** Name and state of the ID typed into the form. Only what the form needs to show. */
    public function lookup(Request $request, MemberJoinService $joins): JsonResponse
    {
        $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];
        $target = User::query()->listed()->whereIn('role', UserRole::sponsorValues())->find($id);

        if (! $target) {
            return response()->json(['found' => false, 'message' => __('No member has this ID.')]);
        }

        return response()->json([
            'found' => true,
            'name' => $target->name,
            'obstacle' => $joins->joinObstacle($target, checkBalance: false),
        ]);
    }

    public function store(ActivateIdRequest $request, MemberJoinService $joins): RedirectResponse
    {
        $target = User::query()->listed()->whereIn('role', UserRole::sponsorValues())->find($request->integer('user_id'));

        if (! $target) {
            return back()->withInput()->with('error', __('No member has this ID.'));
        }

        try {
            $joins->activateFor($request->user(), $target, $request->validated('source'));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('activation-fund.index')->with('success', __(':name (ID :id) is active and in Circle 1. Paid with demo credits; no real USDT was used.', ['name' => $target->name, 'id' => $target->id]));
    }
}
