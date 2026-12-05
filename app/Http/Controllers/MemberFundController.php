<?php

namespace App\Http\Controllers;

use App\Http\Requests\LedgerFilterRequest;
use App\Http\Requests\PlacementFilterRequest;
use App\Models\User;
use App\Services\Circle\CirclePlacementReportService;
use App\Services\Circle\RecycleOverviewService;
use App\Services\Incentive\ClubFundService;
use App\Services\Wallet\FundFlowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Recycles, placements, upgrades, Fund Flow and Club Fund of one member. View only.
 * Members see themselves (no {user} in the URL); an admin can open any member.
 */
class MemberFundController extends Controller
{
    public function __construct(private readonly FundFlowService $funds)
    {
    }

    public function recycles(Request $request, RecycleOverviewService $recycles, ?User $user = null): View
    {
        $member = $this->member($request, $user);

        return view('funds.recycles', [
            'member' => $member,
            'summary' => $this->funds->memberSummary($member),
            'overview' => $recycles->forMember($member, $request->integer('page', 1)),
        ]);
    }

    public function placements(PlacementFilterRequest $request, CirclePlacementReportService $reports, ?User $user = null): View
    {
        $member = $this->member($request, $user);

        return view('funds.placements', [
            'member' => $member,
            'summary' => $this->funds->memberSummary($member),
            'placements' => $reports->placements($request->validated(), $member),
            'filters' => $request->validated(),
        ]);
    }

    public function upgrades(Request $request, CirclePlacementReportService $reports, ?User $user = null): View
    {
        $member = $this->member($request, $user);

        return view('funds.upgrades', [
            'member' => $member,
            'summary' => $this->funds->memberSummary($member),
            'upgrades' => $reports->upgrades($member),
            'progress' => $reports->upgradesInProgress($member),
        ]);
    }

    public function flow(LedgerFilterRequest $request, ?User $user = null): View
    {
        $member = $this->member($request, $user);

        return view('funds.flow', [
            'member' => $member,
            'summary' => $this->funds->memberSummary($member),
            'entries' => $this->funds->memberFlow($member, $request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    public function club(LedgerFilterRequest $request, ClubFundService $club, ?User $user = null): View
    {
        $member = $this->member($request, $user);

        return view('funds.club', [
            'member' => $member,
            'summary' => $this->funds->memberSummary($member),
            'income' => $club->memberIncome($member),
            'entries' => $this->funds->clubFund($member, $request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    private function member(Request $request, ?User $user): User
    {
        if ($user === null) {
            return $request->user();
        }

        Gate::authorize('viewAny', User::class);
        abort_if($user->isSuperAdmin(), 404);   // admins have no boards

        return $user;
    }
}
