<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType as Account;
use App\Enums\LedgerCategory;
use App\Enums\PlacementSource;
use App\Models\CircleMembership;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use Generator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as BaseBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Reads the demo ledger for the Fund Flow screens. It never writes. SIMULATION ONLY.
 */
class FundFlowService
{
    private const CSV_HEADINGS = [
        'Transaction', 'Event ID', 'Date', 'Board owner', 'ID of', 'Circle', 'Board', 'Position',
        'Category', 'From', 'To', 'Demo credits (SIMULATION ONLY)', 'Status', 'Description',
    ];

    public function __construct(
        private readonly DemoWalletService $wallets,
        private readonly CompanyAccountService $company,
    ) {
    }

    /**
     * @return array{income: float, benefits: float, club_fund: float, held: float, pending: float, recycle: ?int}
     */
    public function memberSummary(User $member): array
    {
        return $this->memberTotals([$member->id])[$member->id] + [
            // Part of the income: IDs that recycles sent to this member's board.
            'benefits' => (float) DemoLedgerEntry::where('to_account_id', $this->wallets->wallet($member)->id)
                ->whereHas('position', fn ($q) => $q->whereIn('source', [
                    PlacementSource::SponsorRecycle, PlacementSource::SponsorLevel, PlacementSource::DownlineLevel,
                ]))->sum('amount'),
        ];
    }

    /**
     * Totals of several members in a fixed number of queries.
     *
     * @param  list<int>  $ids
     * @return array<int, array{income: float, club_fund: float, held: float, pending: float, recycle: ?int}>
     */
    public function memberTotals(array $ids): array
    {
        $personal = fn (Account $type, string $side, array $except = []) => $this->entries()
            ->when($except, fn ($q) => $q->whereNotIn('e.category', array_map(fn (LedgerCategory $c) => $c->value, $except)))
            ->join('demo_accounts as a', 'a.id', '=', "e.{$side}_account_id")
            ->where('a.type', $type->value)->whereIn('a.user_id', $ids)
            ->groupBy('a.user_id')->selectRaw('a.user_id as owner, SUM(e.amount) as total')->pluck('total', 'owner');

        $boards = fn (Account $type, string $side) => $this->entries()
            ->join('circle_memberships as m', 'm.id', '=', 'e.circle_membership_id')
            ->leftJoin('magic_table_positions as s', 's.id', '=', 'e.magic_table_position_id')
            ->leftJoin('magic_tables as t', 't.id', '=', 's.magic_table_id')
            ->where("e.{$side}_account_id", $this->wallets->system($type)->id)
            ->whereIn(DB::raw('COALESCE(t.user_id, m.user_id)'), $ids)
            ->groupByRaw('COALESCE(t.user_id, m.user_id)')
            ->selectRaw('COALESCE(t.user_id, m.user_id) as owner, SUM(e.amount) as total')->pluck('total', 'owner');

        $income = $personal(Account::Wallet, 'to', LedgerCategory::notIncome());   // given credits and seat refunds are not income
        [$heldIn, $heldOut] = [$personal(Account::Hold, 'to'), $personal(Account::Hold, 'from')];
        $club = $boards(Account::ClubFund, 'to');
        [$pendingIn, $pendingOut] = [$boards(Account::PendingRules, 'to'), $boards(Account::PendingRules, 'from')];
        $recycle = CircleMembership::whereIn('user_id', $ids)->whereHas('circle', fn ($q) => $q->where('level', 1))
            ->groupBy('user_id')->selectRaw('user_id, MAX(recycle_no) as recycle')->toBase()->pluck('recycle', 'user_id');

        $totals = [];
        foreach ($ids as $id) {
            $totals[$id] = [
                'income' => (float) ($income[$id] ?? 0),
                'club_fund' => (float) ($club[$id] ?? 0),
                'held' => round(($heldIn[$id] ?? 0) - ($heldOut[$id] ?? 0), 2),
                'pending' => round(($pendingIn[$id] ?? 0) - ($pendingOut[$id] ?? 0), 2),
                'recycle' => isset($recycle[$id]) ? (int) $recycle[$id] : null,
            ];
        }

        return $totals;
    }

    /**
     * Every movement on the member's boards and tables, and every movement their ID made elsewhere.
     *
     * @param  array<string, mixed>  $filters
     */
    public function memberFlow(User $member, array $filters = []): LengthAwarePaginator
    {
        return $this->page(DemoLedgerEntry::query()->where(fn (Builder $q) => $q
            ->where('source_user_id', $member->id)
            ->orWhereHas('membership', fn ($m) => $m->where('user_id', $member->id))
            ->orWhereHas('tablePosition.magicTable', fn ($t) => $t->where('user_id', $member->id))
        ), $filters);
    }

    /**
     * What went to the Club Fund: from one member's boards and tables, or from everyone.
     *
     * @param  array<string, mixed>  $filters
     */
    public function clubFund(?User $member = null, array $filters = []): LengthAwarePaginator
    {
        return $this->page(DemoLedgerEntry::query()
            ->where('to_account_id', $this->wallets->system(Account::ClubFund)->id)
            ->when($member, fn (Builder $q) => $q->where(fn (Builder $own) => $own
                ->where(fn (Builder $circle) => $circle->whereNull('magic_table_position_id')
                    ->whereHas('membership', fn ($m) => $m->where('user_id', $member->id)))
                ->orWhereHas('tablePosition.magicTable', fn ($t) => $t->where('user_id', $member->id))
            )), $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function ledger(array $filters = []): LengthAwarePaginator
    {
        return $this->page(DemoLedgerEntry::query(), $filters);
    }

    /** Personal income from circle positions, all members together. */
    public function circleIncome(): float
    {
        return (float) DemoLedgerEntry::whereIn('category', LedgerCategory::circleIncome())->sum('amount');
    }

    /**
     * Where all demo credits are now. `joined` always equals the sum of the others.
     *
     * @return array{joined: float, member_income: float, held: float, club_fund: float, activation_fund: float, company: float, pending: float, held_income: float, activation_wallets: float, withdrawn: float, balanced: bool}
     */
    public function platformSummary(): array
    {
        $systems = $this->company->systemBalances();
        $summary = [
            'member_income' => $this->typeBalance(Account::Wallet),
            'held' => $this->typeBalance(Account::Hold),
            'club_fund' => $systems['club_fund'],
            'activation_fund' => $systems['activation_fund'],
            'company' => $this->company->balance(),
            'pending' => $systems['pending_rules'],
            // Circle income rules of 2026-12-05
            'held_income' => $this->typeBalance(Account::HeldIncome),
            'activation_wallets' => $this->typeBalance(Account::ActivationWallet),
            'withdrawn' => $this->typeBalance(Account::Withdrawn),
        ];
        $joined = -$this->wallets->balance($this->wallets->system(Account::Issuer));

        return ['joined' => $joined] + $summary + ['balanced' => abs($joined - array_sum($summary)) < 0.005];
    }

    /**
     * The filtered ledger as CSV rows, oldest first, read in small portions.
     *
     * @param  array<string, mixed>  $filters
     * @return Generator<int, list<string>>
     */
    public function csvRows(array $filters): Generator
    {
        yield self::CSV_HEADINGS;

        foreach ($this->wallets->filter(DemoLedgerEntry::query()->with('placementEvent'), $filters)->lazyById(200) as $entry) {
            yield array_map($this->csvSafe(...), [
                $entry->reference(),
                $entry->placementEvent?->reference() ?? '',
                $entry->created_at->format('Y-m-d H:i:s'),
                $entry->ownerName(),
                $entry->sourceUser?->name ?? '',
                $entry->circle?->name ?? '',
                $entry->tablePosition ? 'Magic Table' : ($entry->membership?->boardLabel() ?? ''),
                (string) ($entry->tablePosition?->position_no ?? $entry->position?->position_no ?? ''),
                $entry->category->label(),
                $entry->senderLabel(),
                $entry->toAccount->label(),
                (string) $entry->amount,
                $entry->statusLabel(),
                $entry->description,
            ]);
        }
    }

    /** A name that starts like a formula must not run as one in Excel. */
    private function csvSafe(string $value): string
    {
        return preg_match('/\A[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function page(Builder $query, array $filters): LengthAwarePaginator
    {
        return $this->wallets->filter($query, $filters)->latest('id')->paginate(DemoWalletService::PER_PAGE)->withQueryString();
    }

    private function typeBalance(Account $type): float
    {
        $sum = fn (string $side) => (float) $this->entries()->join('demo_accounts as a', 'a.id', '=', "e.{$side}_account_id")
            ->where('a.type', $type->value)->sum('e.amount');

        return round($sum('to') - $sum('from'), 2);
    }

    private function entries(): BaseBuilder
    {
        return DB::table('demo_ledger_entries as e');
    }
}
