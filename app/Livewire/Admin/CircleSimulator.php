<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\CircleMembership;
use App\Models\User;
use App\Services\Circle\CircleOverviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin circle overview: pick a member and see their boards. VIEW ONLY.
 * Boards are filled automatically when members join with a referral code
 * (client decision 2026-12-01); the admin never fills positions. SIMULATION ONLY.
 */
class CircleSimulator extends Component
{
    use WithPagination;

    #[Url(as: 'member')]
    public ?int $userId = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', CircleMembership::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'userId' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', UserRole::sponsorValues())],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['userId' => 'member'];
    }

    public function updatedSearch(): void
    {
        $this->validateOnly('search');
        $this->resetPage();
    }

    public function selectUser(int $id): void
    {
        $this->authorize('viewAny', CircleMembership::class);
        $this->userId = $id;
        $this->validateOnly('userId');
    }

    public function render(CircleOverviewService $overview): View
    {
        $members = User::query()->listed()
            ->whereIn('role', UserRole::sponsorValues())
            ->when($this->search !== '', fn ($q) => $q->search($this->search))
            ->withExists('circleMemberships as in_simulation')
            ->orderByRaw('join_sequence IS NULL')->orderBy('join_sequence')->orderBy('name')
            ->paginate(10, ['id', 'name', 'email', 'is_active', 'referral_code', 'sponsor_id']);

        $selected = $this->userId ? User::whereIn('role', UserRole::sponsorValues())->with('sponsor:id,name')->withCount('referrals')->find($this->userId) : null;

        return view('livewire.admin.circle-simulator', [
            'totals' => $overview->totals(),
            'members' => $members,
            'selected' => $selected,
            'overview' => $selected ? $overview->forUser($selected) : collect(),
            'detailsUrl' => fn (int $level) => route('admin.circles.show', [$selected, $level]),
            'events' => $selected ? $overview->recentEvents($selected) : collect(),
        ]);
    }
}
