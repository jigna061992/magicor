<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Enums\DemoAccountType;
use App\Services\Circle\CircleIncomeReportService;
use App\Services\Circle\CircleOverviewService;
use App\Services\Circle\CircleRecycleService;
use App\Services\MagicTable\MagicTableService;
use App\Services\Referral\ReferralCodeService;
use App\Services\Referral\ReferralService;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReferralCodeService $codes,
        private readonly DemoWalletService $wallets,
        private readonly ReferralService $referrals,
        private readonly CircleRecycleService $recycles,
        private readonly CircleOverviewService $circles,
        private readonly MagicTableService $tables,
        private readonly CircleIncomeReportService $reports,
    ) {
    }

    /**
     * Member dashboard. A Super Admin is sent to the admin dashboard.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return $this->dashboard($request->user(), [
            'circles' => route('circles.index'),
            'wallet' => route('wallet.index'),
            'recycles' => route('recycles.index'),
        ]);
    }

    /**
     * The same page of any member, for the admin. Nothing can be changed there.
     */
    public function show(User $user): View
    {
        Gate::authorize('viewAny', User::class);
        abort_if($user->isSuperAdmin(), 404);

        return $this->dashboard($user, [
            'circles' => route('admin.circles.index', ['member' => $user->id]),
            'wallet' => route('admin.users.funds', $user),
            'recycles' => route('admin.users.recycles', $user),
        ], readOnly: true);
    }

    /**
     * @param  array{circles: string, wallet: string, recycles: string}  $links
     */
    private function dashboard(User $user, array $links, bool $readOnly = false): View
    {
        return view('dashboard', [
            'user' => $user->load('sponsor:id,name,referral_code'),
            'links' => $links,
            'readOnly' => $readOnly,
            'wallet' => $this->wallets->summary($user),
            'referralLink' => $user->referral_code ? $this->codes->link($user) : null,
            'records' => $this->wallets->history($user)->getCollection()->take(8),
            'activationFund' => $this->reports->activationFund($user),
            'clubFromBoards' => $this->reports->clubFundFromBoards($user),
            'clubFromBoardsTotal' => app(\App\Services\Wallet\FundFlowService::class)->memberTotals([$user->id])[$user->id]['club_fund'],
            'clubFundTotal' => $this->wallets->balance($this->wallets->system(DemoAccountType::ClubFund)),
            'circles' => $this->circles->forUser($user),
            'tables' => $this->tables->forUser($user),
            'downlineCount' => $this->referrals->getAllDownlineUsers($user)->count(),
            'directCount' => $user->referrals()->count(),
        ]);
    }
}
