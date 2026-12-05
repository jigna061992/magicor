<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Referral\ReferralService;
use App\Services\Referral\RootUserService;
use App\Services\Referral\SponsorResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sponsor, direct referrals and the tree below one member.
 */
class ReferralController extends Controller
{
    /** Levels drawn in the tree; the counts above it cover every level. */
    private const TREE_DEPTH = 5;

    public function __construct(private readonly ReferralService $referrals, private readonly SponsorResolver $line)
    {
    }

    public function index(Request $request): View
    {
        return $this->tree($request->user());
    }

    public function adminIndex(RootUserService $roots, ?User $user = null): View
    {
        Gate::authorize('viewAny', User::class);

        // Start at the root; before it is seeded, at the first member.
        $member = $user ?? $roots->getRootUser() ?? User::query()->sponsors()->orderBy('id')->firstOrFail();

        return $this->tree($member, User::query()->sponsors()->whereNull('sponsor_id')->orderBy('id')->get(['id', 'name', 'role']));
    }

    private function tree(User $member, $tops = null): View
    {
        $downline = $this->referrals->getAllDownlineUsers($member);

        return view('referrals.index', [
            'member' => $member,
            'sponsor' => $this->referrals->getSponsor($member),
            'uplines' => $this->line->sponsorsOf($member, SponsorResolver::HIGHEST_N),
            'downlines' => $this->line->downlinesOf($member, SponsorResolver::HIGHEST_N),
            'direct' => $member->referrals()->latest('id')->paginate(10),
            'level' => $this->referrals->getReferralLevel($member),
            'total' => $downline->count(),
            'perLevel' => $downline->countBy('referral_level'),
            'tree' => $this->referrals->buildTree($member, $downline->where('referral_level', '<=', self::TREE_DEPTH)),
            'depth' => self::TREE_DEPTH,
            'tops' => $tops,
        ]);
    }
}
