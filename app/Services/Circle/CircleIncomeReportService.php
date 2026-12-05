<?php

namespace App\Services\Circle;

use App\Enums\DemoAccountType as Account;
use App\Enums\LedgerCategory as Category;
use App\Models\Circle;
use App\Models\CircleHeldIncome;
use App\Models\CircleMembership;
use App\Models\CircleReferralEligibility;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Wallet\DemoWalletService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the circle income rules of 2026-12-05 for the screens: eligibility per circle, income on hold and released,
 * Club Fund shares, and the Activation Funds. Reads only. SIMULATION ONLY.
 */
class CircleIncomeReportService
{
    public const NOT_ELIGIBLE = 'NOT ELIGIBLE';

    public const ELIGIBLE = 'ELIGIBLE';

    public const ON_HOLD = 'INCOME ON HOLD';

    public const RELEASED = 'INCOME RELEASED';

    public function __construct(
        private readonly DemoWalletService $wallets,
        private readonly CircleEligibilityService $eligibility,
    ) {
    }

    /**
     * One row for each of the 15 circles of one member.
     *
     * @return Collection<int, array{circle: Circle, entered: bool, directs: int, direct: ?User, qualified_at: ?Carbon, held: float, released: float, income: float, club: float, activation: float, status: string}>
     */
    public function memberCircles(User $member): Collection
    {
        $entered = CircleMembership::where('user_id', $member->id)->distinct()->pluck('circle_id')->flip();
        $records = CircleReferralEligibility::where('user_id', $member->id)->with('directReferral:id,name')->get()->keyBy('circle_id');
        $directCount = $this->eligibility->directCount($member);
        $held = CircleHeldIncome::where('user_id', $member->id)->groupBy('circle_id', 'status')
            ->selectRaw('circle_id, status, SUM(amount) as total')->toBase()->get()->groupBy('circle_id');
        $amounts = $this->circleAmounts([$member->id]);

        return Circle::orderBy('level')->get()->map(function (Circle $circle) use ($member, $entered, $records, $directCount, $held, $amounts) {
            $record = $records->get($circle->id);
            $sum = fn (string $status) => (float) ($held->get($circle->id)?->firstWhere('status', $status)?->total ?? 0);
            $row = [
                'circle' => $circle,
                'entered' => $entered->has($circle->id),
                'directs' => $record ? max($directCount, $circle->level) : $directCount,
                'direct' => $record?->directReferral,
                'qualified_at' => $record?->qualified_at,
                'held' => $sum(CircleHeldIncome::HOLD),
                'released' => $sum(CircleHeldIncome::RELEASED),
            ] + ($amounts[$member->id][$circle->id] ?? ['income' => 0.0, 'club' => 0.0, 'activation' => 0.0]);

            return $row + ['status' => $this->status($row['held'], $row['released'], $record !== null || $directCount >= $circle->level)];
        });
    }

    /**
     * Every member and circle with a board, for the admin.
     *
     * @param  array{search?: ?string, circle?: ?int, status?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function adminRows(array $filters): LengthAwarePaginator
    {
        // Activated, active, not deleted directs: at least as many as the circle level (CountsActiveDirects)
        $directs = '(SELECT COUNT(*) FROM users d WHERE d.sponsor_id = b.user_id AND d.is_active = 1 AND d.activation_status = \'active\' AND d.deleted_at IS NULL)';
        $qualified = fn ($q) => $q->select(DB::raw(1))->from('circle_referral_eligibilities as q')->whereColumn('q.user_id', 'b.user_id')->whereColumn('q.circle_id', 'b.circle_id');
        $held = fn (string $status) => fn ($q) => $q->select(DB::raw(1))->from('circle_held_incomes as h')
            ->whereColumn('h.user_id', 'b.user_id')->whereColumn('h.circle_id', 'b.circle_id')->where('h.status', $status);

        $page = DB::table('circle_memberships as b')->join('circles as c', 'c.id', '=', 'b.circle_id')->join('users as u', 'u.id', '=', 'b.user_id')
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->whereIn('b.user_id', User::query()->search($search)->select('id')))
            ->when($filters['circle'] ?? null, fn ($q, $level) => $q->where('c.level', $level))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('b.started_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('b.started_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($filters['status'] ?? null, fn ($q, $status) => match ($status) {
                'hold' => $q->whereExists($held(CircleHeldIncome::HOLD)),
                'released' => $q->whereExists($held(CircleHeldIncome::RELEASED)),
                'eligible' => $q->where(fn ($w) => $w->whereExists($qualified)->orWhereRaw("{$directs} >= c.level")),
                default => $q->whereNotExists($qualified)->whereRaw("{$directs} < c.level"),
            })
            ->groupBy('b.user_id', 'b.circle_id', 'u.name', 'c.level', 'c.amount')
            ->orderBy('b.user_id')->orderBy('c.level')
            ->selectRaw('b.user_id, b.circle_id, u.name, c.level, c.amount, MIN(b.started_at) as started_at')
            ->paginate(DemoWalletService::PER_PAGE)->withQueryString();

        $ids = $page->getCollection()->pluck('user_id')->unique()->values()->all();
        $records = CircleReferralEligibility::whereIn('user_id', $ids)->with('directReferral:id,name')->get()->groupBy('user_id');
        $counts = User::query()->listed()->whereIn('sponsor_id', $ids)->where('is_active', true)->where('activation_status', 'active')
            ->toBase()->groupBy('sponsor_id')->selectRaw('sponsor_id, COUNT(*) as total')->pluck('total', 'sponsor_id');
        $held = CircleHeldIncome::whereIn('user_id', $ids)->groupBy('user_id', 'circle_id', 'status')
            ->selectRaw('user_id, circle_id, status, SUM(amount) as total')->toBase()->get();
        $amounts = $this->circleAmounts($ids);

        $page->getCollection()->transform(function ($row) use ($records, $counts, $held, $amounts) {
            $record = $records->get($row->user_id)?->firstWhere('circle_id', $row->circle_id);
            $sum = fn (string $status) => (float) ($held->where('user_id', $row->user_id)->where('circle_id', $row->circle_id)->firstWhere('status', $status)?->total ?? 0);
            $count = (int) ($counts[$row->user_id] ?? 0);
            $eligible = $record !== null || $count >= $row->level;
            $data = ['held' => $sum(CircleHeldIncome::HOLD), 'released' => $sum(CircleHeldIncome::RELEASED)]
                + ($amounts[$row->user_id][$row->circle_id] ?? ['income' => 0.0, 'club' => 0.0, 'activation' => 0.0]);

            return (object) ((array) $row + $data + [
                'directs' => $count,
                'direct' => $record?->directReferral,
                'qualified_at' => $record?->qualified_at,
                'status' => $this->status($data['held'], $data['released'], $eligible),
            ]);
        });

        return $page;
    }

    /**
     * Totals of the whole platform for the admin.
     *
     * @return array{held: float, released: float, club_from_circles: float, activation_received: float, activation_used: float, activation_balance: float}
     */
    public function platformTotals(): array
    {
        $sumTo = fn (string $side) => (float) DB::table('demo_ledger_entries as e')->join('demo_accounts as a', 'a.id', '=', "e.{$side}_account_id")
            ->where('a.type', Account::ActivationWallet->value)->sum('e.amount');

        return [
            'held' => (float) CircleHeldIncome::onHold()->sum('amount'),
            'released' => (float) CircleHeldIncome::where('status', CircleHeldIncome::RELEASED)->sum('amount'),
            'club_from_circles' => (float) DemoLedgerEntry::where('category', Category::CircleClubShare)->sum('amount'),
            'activation_received' => $sumTo('to'),
            'activation_used' => $sumTo('from'),
            'activation_balance' => round($sumTo('to') - $sumTo('from'), 2),
        ];
    }

    /**
     * Totals of one member's Activation Fund.
     *
     * @return array{balance: float, received: float, used: float}
     */
    public function activationFund(User $member): array
    {
        $account = $this->wallets->activationWallet($member)->id;
        $received = (float) DemoLedgerEntry::where('to_account_id', $account)->sum('amount');
        $used = (float) DemoLedgerEntry::where('from_account_id', $account)->sum('amount');

        return ['balance' => round($received - $used, 2), 'received' => $received, 'used' => $used];
    }

    /**
     * Movements of one member's Activation Fund, or of all of them.
     *
     * @param  array{search?: ?string, category?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function activationHistory(?User $member, array $filters = []): LengthAwarePaginator
    {
        $accounts = fn ($q) => $member
            ? $q->where('user_id', $member->id)->where('type', Account::ActivationWallet)
            : $q->where('type', Account::ActivationWallet);

        return $this->wallets->filter(DemoLedgerEntry::query()->where(fn (Builder $q) => $q->whereHas('toAccount', $accounts)->orWhereHas('fromAccount', $accounts)), $filters)
            ->latest('id')->paginate(DemoWalletService::PER_PAGE)->withQueryString();
    }

    /**
     * What the Club Fund got from the member's own boards and Magic Tables, newest first: which ID and which placement.
     *
     * @return Collection<int, DemoLedgerEntry>
     */
    public function clubFundFromBoards(User $member, int $limit = 6): Collection
    {
        return DemoLedgerEntry::where('to_account_id', $this->wallets->system(Account::ClubFund)->id)
            ->where(fn (Builder $own) => $own
                ->where(fn (Builder $circle) => $circle->whereNull('magic_table_position_id')->whereHas('membership', fn ($m) => $m->where('user_id', $member->id)))
                ->orWhereHas('tablePosition.magicTable', fn ($t) => $t->where('user_id', $member->id)))
            ->with(['circle', 'membership', 'position', 'sourceUser:id,name', 'placementEvent'])->latest('id')->limit($limit)->get();
    }

    private function status(float $held, float $released, bool $eligible): string
    {
        return match (true) {
            $held > 0 => self::ON_HOLD,
            $released > 0 => self::RELEASED,
            $eligible => self::ELIGIBLE,
            default => self::NOT_ELIGIBLE,
        };
    }

    /**
     * Per member and circle: income paid to the member, the Club Fund half, and the Circle 15 Activation Fund half.
     *
     * @param  list<int>  $ids
     * @return array<int, array<int, array{income: float, club: float, activation: float}>>
     */
    private function circleAmounts(array $ids): array
    {
        $rows = DB::table('demo_ledger_entries as e')->join('circle_memberships as m', 'm.id', '=', 'e.circle_membership_id')
            ->whereIn('m.user_id', $ids)->whereNull('e.magic_table_position_id')
            ->whereIn('e.category', [Category::CircleIncome->value, Category::CircleClubShare->value, Category::CircleFifteenActivation->value])
            ->groupBy('m.user_id', 'e.circle_id', 'e.category')->selectRaw('m.user_id, e.circle_id, e.category, SUM(e.amount) as total')->get();

        $result = [];
        foreach ($rows as $row) {
            $key = [Category::CircleIncome->value => 'income', Category::CircleClubShare->value => 'club', Category::CircleFifteenActivation->value => 'activation'][$row->category];
            $result[$row->user_id][$row->circle_id] ??= ['income' => 0.0, 'club' => 0.0, 'activation' => 0.0];
            $result[$row->user_id][$row->circle_id][$key] = (float) $row->total;
        }

        return $result;
    }
}
