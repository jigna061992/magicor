<?php

namespace App\Services\Wallet;

use App\Enums\LedgerCategory as Category;
use App\Models\Circle;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Where a member's income comes from, read from the demo ledger only (nothing is calculated again). SIMULATION ONLY.
 *
 *  - Circles, per circle and recycle (the member's own boards): what reached the member's Main Wallet, what went to the
 *    Club Fund by the position rule of the PDF (e.g. Recycle 2 and 4, first position), the Club Fund half of a paid income
 *    (client decision E2), and the Circle 15 half to the own Activation Fund (E4).
 *  - Magic Tables, per level (the member's own tables): seat 1 Club Fund, seat 2 Activation Fund, seat 3 the member.
 *  - Club Fund incomes: Direct Referral Incentive, Value Back Bonus, Royalty, Salary.
 */
class IncomeSourceService
{
    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /**
     * @return array{
     *     boards: list<array{level: int, amount: float, recycle: int, income: float, club_rule: float, club_half: float, activation: float}>,
     *     tables: list<array{level: int, amount: float, club: float, activation: float, income: float}>,
     *     incentives: array<string, float>,
     *     totals: array{board_income: float, club_rule: float, club_half: float, club: float, activation: float, table_income: float, table_club: float, gross: float}
     * }
     */
    public function forMember(User $member): array
    {
        $circles = Circle::orderBy('level')->get(['id', 'level', 'amount'])->keyBy('id');
        $wallet = $this->wallets->wallet($member)->id;

        // Circle boards: one row per circle and recycle
        $boardRows = DB::table('demo_ledger_entries as e')->join('circle_memberships as m', 'm.id', '=', 'e.circle_membership_id')
            ->where('m.user_id', $member->id)->whereNull('e.magic_table_position_id')
            ->whereIn('e.category', [Category::CircleIncome->value, Category::ReturnedAmount->value, Category::ClubFund->value, Category::CircleClubShare->value, Category::CircleFifteenActivation->value])
            ->groupBy('m.circle_id', 'm.recycle_no', 'e.category', 'e.to_account_id')
            ->selectRaw('m.circle_id, m.recycle_no, e.category, e.to_account_id, SUM(e.amount) as total')->get();

        $boards = [];
        foreach ($boardRows as $row) {
            $key = match (true) {
                in_array($row->category, [Category::CircleIncome->value, Category::ReturnedAmount->value], true) => (int) $row->to_account_id === (int) $wallet ? 'income' : null,
                $row->category === Category::ClubFund->value => 'club_rule',
                $row->category === Category::CircleClubShare->value => 'club_half',
                default => 'activation',
            };
            if ($key === null) {
                continue;   // a circle income of this board that was paid to someone else's wallet
            }
            $circle = $circles[$row->circle_id];
            $boards[$circle->level.'-'.$row->recycle_no] ??= ['level' => $circle->level, 'amount' => (float) $circle->amount, 'recycle' => (int) $row->recycle_no,
                'income' => 0.0, 'club_rule' => 0.0, 'club_half' => 0.0, 'activation' => 0.0];
            $boards[$circle->level.'-'.$row->recycle_no][$key] += (float) $row->total;
        }
        uksort($boards, fn ($a, $b) => array_map('intval', explode('-', $a)) <=> array_map('intval', explode('-', $b)));

        // Magic Tables the member owns: one row per level
        $tableRows = DB::table('demo_ledger_entries as e')->join('magic_table_positions as p', 'p.id', '=', 'e.magic_table_position_id')
            ->join('magic_tables as t', 't.id', '=', 'p.magic_table_id')->where('t.user_id', $member->id)
            ->whereIn('e.category', [Category::ClubFund->value, Category::ActivationFund->value, Category::MagicTableIncome->value])
            ->groupBy('t.circle_id', 'e.category')->selectRaw('t.circle_id, e.category, SUM(e.amount) as total')->get();

        $tables = [];
        foreach ($tableRows as $row) {
            $circle = $circles[$row->circle_id];
            $tables[$circle->level] ??= ['level' => $circle->level, 'amount' => (float) $circle->amount, 'club' => 0.0, 'activation' => 0.0, 'income' => 0.0];
            $tables[$circle->level][[Category::ClubFund->value => 'club', Category::ActivationFund->value => 'activation', Category::MagicTableIncome->value => 'income'][$row->category]] += (float) $row->total;
        }
        ksort($tables);

        $summary = $this->wallets->summary($member);
        $incentives = [
            'referral' => $summary['referral'],
            'value_back' => $summary['value_back'],
            'royalty' => $summary['royalty'],
            'salary' => $summary['salary'],
        ];

        $sum = fn (array $rows, string $key) => round(array_sum(array_column($rows, $key)), 2);
        $totals = [
            'board_income' => $sum($boards, 'income'),
            'club_rule' => $sum($boards, 'club_rule'),
            'club_half' => $sum($boards, 'club_half'),
            'activation' => $sum($boards, 'activation'),
            'table_income' => $sum($tables, 'income'),
            'table_club' => $sum($tables, 'club'),
        ];
        $totals['club'] = round($totals['club_rule'] + $totals['club_half'] + $totals['table_club'], 2);
        // What the member's paid circle incomes were before the Club Fund half and the Circle 15 half were taken
        $totals['gross'] = round($summary['received'] + $totals['club_half'] + $totals['activation'], 2);

        return ['boards' => array_values($boards), 'tables' => array_values($tables), 'incentives' => $incentives, 'totals' => $totals];
    }
}
