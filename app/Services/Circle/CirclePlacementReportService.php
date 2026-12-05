<?php

namespace App\Services\Circle;

use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PlacementSource;
use App\Enums\PlacementStatus;
use App\Enums\PositionAction;
use App\Enums\UserRole;
use App\Models\CircleEvent;
use App\Models\CircleMembership;
use App\Models\CirclePlacementEvent;
use App\Models\User;
use App\Services\Wallet\FundFlowService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reads placements, upgrades and totals for the report screens. It never writes. SIMULATION ONLY.
 */
class CirclePlacementReportService
{
    public const PER_PAGE = 20;

    public function __construct(private readonly FundFlowService $funds)
    {
    }

    /**
     * @return array<string, int|float>
     */
    public function totals(): array
    {
        $boards = CircleMembership::query()->toBase()->selectRaw('status, recycle_no = 0 as is_first, COUNT(*) as total')->groupBy('status', 'is_first')->get();
        $count = fn (MembershipStatus $status, bool $first) => (int) $boards->where('status', $status->value)->where('is_first', (int) $first)->sum('total');
        $kinds = CirclePlacementEvent::query()->toBase()->selectRaw('kind, COUNT(*) as total')->groupBy('kind')->pluck('total', 'kind');
        $money = $this->funds->platformSummary();

        return [
            'users' => User::listed()->whereIn('role', UserRole::sponsorValues())->count(),
            'circles' => $count(MembershipStatus::Active, true) + $count(MembershipStatus::Completed, true),
            'first_completed' => $count(MembershipStatus::Completed, true),
            'recycles_active' => $count(MembershipStatus::Active, false),
            'recycles_completed' => $count(MembershipStatus::Completed, false),
            'placements' => (int) $kinds->sum(),
            'sponsor_placements' => (int) $kinds->get(PlacementSource::SponsorLevel->value, 0),
            'downline_placements' => (int) $kinds->get(PlacementSource::DownlineLevel->value, 0),
            'upgrades' => CircleMembership::where('started_via', MembershipSource::AutoUpgrade)->count(),
            'waiting' => CirclePlacementEvent::where('status', PlacementStatus::Waiting)->count(),
            'club_fund' => $money['club_fund'],
            'circle_income' => $this->funds->circleIncome(),
        ];
    }

    /**
     * Every placement, or those a member sent or received.
     *
     * @param  array{kind?: ?string, status?: ?string, circle?: ?int, recycle?: ?int, search?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function placements(array $filters = [], ?User $member = null): LengthAwarePaginator
    {
        return CirclePlacementEvent::query()
            ->with(['circle', 'owner:id,name', 'incomingUser:id,name', 'destinationOwner:id,name', 'sourceBoard', 'sourcePosition', 'destinationPosition.membership', 'ledgerEntries.toAccount.user:id,name'])
            ->when($member, fn (Builder $q) => $q->where(fn (Builder $own) => $own->where('owner_id', $member->id)->orWhere('destination_owner_id', $member->id)))
            ->when($filters['kind'] ?? null, fn (Builder $q, $kind) => $q->where('kind', $kind))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['circle'] ?? null, fn (Builder $q, $level) => $q->whereHas('circle', fn ($c) => $c->where('level', $level)))
            ->when(isset($filters['recycle']), fn (Builder $q) => $q->whereHas('sourceBoard', fn ($m) => $m->where('recycle_no', $filters['recycle'])))
            ->when($filters['search'] ?? null, fn (Builder $q, $term) => $q->where(fn (Builder $any) => $any
                ->whereHas('owner', fn ($u) => $u->search($term))
                ->orWhereHas('incomingUser', fn ($u) => $u->search($term))
                ->orWhereHas('destinationOwner', fn ($u) => $u->search($term))))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Both boards of one placement, what happened on its two positions, and the placements before and after it.
     *
     * @return array{event: CirclePlacementEvent, source: CircleMembership, destination: ?CircleMembership, history: Collection<int, CircleEvent>, before: ?CirclePlacementEvent, after: ?CirclePlacementEvent}
     */
    public function details(CirclePlacementEvent $event): array
    {
        $board = fn (?int $id) => $id === null ? null : CircleMembership::with(['user:id,name', 'circle', 'positions.filledBy:id,name,join_sequence', 'positions.ledgerEntries.toAccount.user:id,name'])->find($id);

        return [
            'event' => $event->load(['circle', 'owner', 'incomingUser', 'destinationOwner', 'sourcePosition']),
            'source' => $board($event->source_membership_id),
            'destination' => $board($event->destinationPosition?->circle_membership_id),
            'history' => CircleEvent::with('user:id,name')->whereIn('circle_position_id', array_filter([$event->source_position_id, $event->destination_position_id]))->orderBy('id')->get(),
            'before' => $event->source_position_id ? CirclePlacementEvent::where('destination_position_id', $event->source_position_id)->first() : null,
            'after' => $event->destination_position_id ? CirclePlacementEvent::where('source_position_id', $event->destination_position_id)->first() : null,
        ];
    }

    /**
     * Circles that started by upgrade, newest first.
     */
    public function upgrades(?User $member = null, ?string $search = null): LengthAwarePaginator
    {
        return CircleMembership::query()->where('started_via', MembershipSource::AutoUpgrade)
            ->with(['user:id,name', 'circle', 'parent.circle'])
            ->when($member, fn (Builder $q) => $q->where('user_id', $member->id))
            ->when($search, fn (Builder $q, $term) => $q->whereHas('user', fn ($u) => $u->search($term)))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Recycle 1 boards that hold position 1 and still need position 2 to start the next circle.
     *
     * @return Collection<int, CircleMembership>
     */
    public function upgradesInProgress(?User $member = null): Collection
    {
        return CircleMembership::query()->where('recycle_no', 1)->where('status', MembershipStatus::Active)
            ->whereHas('positions', fn ($p) => $p->where('action', PositionAction::HeldForUpgrade))
            ->whereDoesntHave('positions', fn ($p) => $p->where('action', PositionAction::StartNextCircle))
            ->when($member, fn (Builder $q) => $q->where('user_id', $member->id))
            ->with(['user:id,name', 'circle'])->orderBy('id')->get();
    }
}
