<?php

namespace App\Services\Circle;

use App\Enums\PositionAction;
use App\Models\Circle;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\User;
use App\Services\Referral\SponsorResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Circle 1 of one member, recycle by recycle: what happened on each position, and what the rest will do.
 * Read only.
 */
class RecycleOverviewService
{
    /** First board and Recycles 1 to 22 on the first page. */
    public const PER_PAGE = 23;

    public function __construct(
        private readonly CircleRecycleRuleService $rules,
        private readonly SponsorResolver $sponsors,
    ) {
    }

    /**
     * @return array{current: ?int, completed: int, rows: LengthAwarePaginator}
     */
    public function forMember(User $member, int $page = 1): array
    {
        $circle = Circle::where('level', Circle::FIRST_LEVEL)->firstOrFail();
        $mine = $member->circleMemberships()->where('circle_id', $circle->id);
        $current = (clone $mine)->max('recycle_no');
        $current = $current === null ? null : (int) $current;

        // Recycle 22 and everything after it follow one rule, so always show up to 22, and one step ahead.
        $total = max(22, ($current ?? 0) + 1) + 1;
        $page = min(max(1, $page), (int) ceil($total / self::PER_PAGE));
        $first = ($page - 1) * self::PER_PAGE;
        $numbers = range($first, min($total, $first + self::PER_PAGE) - 1);

        $boards = (clone $mine)->whereIn('recycle_no', $numbers)->with([
            'positions.filledBy:id,name', 'positions.ledgerEntries.toAccount.user:id,name',
            'positions.landedAt.membership.user:id,name', 'positions.waiting',
        ])->get()->keyBy('recycle_no');

        $people = $this->people($member);
        $rows = array_map(fn (int $no) => [
            'recycle' => $no,
            'board' => $boards->get($no),
            'positions' => array_map(fn (int $position) => $this->position($circle, $no, $position, $boards->get($no), $people), [1, 2, 3]),
        ], $numbers);

        return [
            'current' => $current,
            'completed' => (clone $mine)->whereNotNull('completed_at')->count(),
            'rows' => new LengthAwarePaginator($rows, $total, self::PER_PAGE, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]),
        ];
    }

    /**
     * @param  array<string, Collection<int, User>>  $people
     * @return array{no: int, action: PositionAction, outcome: string, n: ?int, person: ?User, seat: ?CirclePosition, filled: bool, next: bool}
     */
    private function position(Circle $circle, int $recycle, int $no, ?CircleMembership $board, array $people): array
    {
        $rule = $this->rules->resolve($circle->level, (string) $circle->amount, $recycle, $no);
        $seat = $board?->positions->firstWhere('position_no', $no);
        $filled = $seat !== null && ! $seat->isAvailable();

        return [
            'no' => $no,
            'action' => $filled ? $seat->action : $rule->action,
            'outcome' => $filled ? $seat->outcome : $rule->description,
            'n' => $rule->targetN,
            'person' => $rule->targetN ? $people[$rule->action->value]->get($rule->targetN - 1) : null,
            'seat' => $seat,
            'filled' => $filled,
            'next' => $seat !== null && ! $filled && $board->positions->first(fn (CirclePosition $p) => $p->isAvailable())?->is($seat),
        ];
    }

    /**
     * @return array<string, Collection<int, User>>
     */
    private function people(User $member): array
    {
        return [
            PositionAction::SponsorPlacement->value => $this->sponsors->sponsorsOf($member, SponsorResolver::HIGHEST_N),
            PositionAction::DownlinePlacement->value => $this->sponsors->downlinesOf($member, SponsorResolver::HIGHEST_N),
        ];
    }
}
