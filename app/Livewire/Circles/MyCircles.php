<?php

namespace App\Livewire\Circles;

use App\Services\Circle\CircleOverviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Read-only circle board for the signed-in member. SIMULATION ONLY.
 */
class MyCircles extends Component
{
    public function render(CircleOverviewService $overview): View
    {
        $user = Auth::user();

        return view('livewire.circles.my-circles', [
            'overview' => $circles = $overview->forUser($user),
            'summary' => $overview->summary($circles),
            'detailsUrl' => fn (int $level) => route('circles.show', $level),
            'events' => $overview->recentEvents($user),
        ]);
    }
}
