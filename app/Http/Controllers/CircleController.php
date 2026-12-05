<?php

namespace App\Http\Controllers;

use App\Models\Circle;
use App\Models\User;
use App\Services\Circle\CircleRecycleService;
use App\Services\Circle\CircleUpgradeService;
use App\Services\Referral\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * One circle of one member: current board, recycle history and upgrade status. View only.
 */
class CircleController extends Controller
{
    public function __construct(
        private readonly CircleRecycleService $recycles,
        private readonly CircleUpgradeService $upgrades,
        private readonly ReferralService $referrals,
    ) {
    }

    public function show(Request $request, int $level): View
    {
        return $this->details($request, $request->user(), $level);
    }

    public function adminShow(Request $request, User $user, int $level): View
    {
        Gate::authorize('viewAny', User::class);

        return $this->details($request, $user, $level);
    }

    private function details(Request $request, User $member, int $level): View
    {
        $recycle = $request->validate(['recycle' => ['nullable', 'integer', 'min:0']])['recycle'] ?? null;
        $downline = $this->referrals->getAllDownlineUsers($member);
        $boards = $this->recycles->getRecycleHistory($member, $level);

        return view('circles.show', [
            'member' => $member,
            'directCount' => $downline->where('referral_level', 1)->count(),
            'downlineCount' => $downline->count(),
            'circle' => Circle::where('level', $level)->firstOrFail(),
            'current' => $recycle === null ? $boards->first() : ($boards->firstWhere('recycle_no', (int) $recycle) ?? abort(404)),
            'boards' => $boards,
            'nextLevel' => $this->upgrades->getNextCircleLevel($level),
            'upgraded' => $this->upgrades->checkUpgradeEligibility($member, $level),
        ]);
    }
}
