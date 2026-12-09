<?php

namespace App\Livewire\Circles;

use App\Services\Circle\CircleOverviewService;
use App\Services\Referral\MemberJoinService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Read-only circle board for the signed-in member. SIMULATION ONLY.
 */
class MyCircles extends Component
{
    public function render(CircleOverviewService $overview, MemberJoinService $joins): View
    {
        $user = Auth::user();

        return view('livewire.circles.my-circles', [
            'overview' => $circles = $overview->forUser($user),
            'summary' => $overview->summary($circles),
            'detailsUrl' => fn (int $level) => route('circles.show', $level),
            'events' => $overview->recentEvents($user),
            // Circle 1 shows "Active" (opens the payment page) until the admin approves the payment.
            'memberMode' => true,
            'activateUrl' => route('payments.create'),
            'activateBlocked' => $user->isActivated() ? false : (bool) $joins->joinObstacle($user, checkBalance: false),
        ]);
    }
}
