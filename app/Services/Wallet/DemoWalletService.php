<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\CircleMembership;
use App\Models\CirclePosition;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use App\Models\MagicTablePosition;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Accounts, ledger entries and balances of demo credits. NOT REAL USDT.
 * Who receives what is decided by CircleDistributionService, never here and never by a request.
 */
class DemoWalletService
{
    public const PER_PAGE = 20;

    /** Of every income that reaches a member's main wallet (client 2026-12-05). The rest stays in the wallet. */
    public const COMPANY_PERCENT = '5';

    public const ACTIVATION_PERCENT = '10';

    public function system(DemoAccountType $type): DemoAccount
    {
        return DemoAccount::firstOrCreate(['code' => strtoupper($type->value)], ['type' => $type]);
    }

    public function wallet(User $user): DemoAccount
    {
        return $this->personal($user, DemoAccountType::Wallet);
    }

    public function hold(User $user): DemoAccount
    {
        return $this->personal($user, DemoAccountType::Hold);
    }

    /** The member's own Activation Fund. It pays for activating IDs, their own or another member's. */
    public function activationWallet(User $user): DemoAccount
    {
        return $this->personal($user, DemoAccountType::ActivationWallet);
    }

    /**
     * Record one movement. The same key is recorded only once, however often it is sent.
     */
    public function transfer(
        string $key,
        DemoAccount $from,
        DemoAccount $to,
        LedgerCategory $category,
        string $amount,
        ?CircleMembership $board,
        ?CirclePosition $position,
        ?User $source,
        string $description,
        ?Carbon $at = null,
        ?MagicTablePosition $tableSeat = null,
    ): DemoLedgerEntry {
        return DB::transaction(function () use ($key, $from, $to, $category, $amount, $board, $position, $source, $description, $at, $tableSeat) {
            $entry = DemoLedgerEntry::firstOrCreate(['idempotency_key' => $key], [
            'from_account_id' => $from->id,
            'to_account_id' => $to->id,
            'category' => $category,
            'amount' => $amount,
            'source_user_id' => $source?->id,
            'circle_id' => $board?->circle_id,
            'circle_membership_id' => $board?->id,
            'circle_position_id' => $position?->id,
            'magic_table_position_id' => $tableSeat?->id,
            'description' => Str::limit($description, 254, '…'),
            'created_at' => $at ?? now(),
            ]);

            if ($entry->wasRecentlyCreated && $to->type === DemoAccountType::Wallet && in_array($category, LedgerCategory::walletIncome(), true)) {
                $this->deductFromIncome($entry, $to, $at);
            }

            return $entry;
        });
    }

    /**
     * 5% of an income to the Company Account and 10% to the member's own Activation Fund; 85% stays in the main wallet.
     * Rounded to the cent, half up; whatever the rounding leaves stays with the member. Each once per income entry.
     */
    private function deductFromIncome(DemoLedgerEntry $income, DemoAccount $wallet, ?Carbon $at): void
    {
        $share = fn (string $percent) => bcdiv(bcadd(bcmul($income->amount, $percent, 4), '0.5', 4), '100', 2);
        $owner = $wallet->user;
        $board = $income->membership;
        $position = $income->position;
        $seat = $income->tablePosition;

        foreach ([
            ['fee', $this->system(DemoAccountType::Company), LedgerCategory::IncomeCompanyFee, $share(self::COMPANY_PERCENT), self::COMPANY_PERCENT.'% to the Company Account'],
            ['activation', $this->activationWallet($owner), LedgerCategory::IncomeActivationShare, $share(self::ACTIVATION_PERCENT), self::ACTIVATION_PERCENT.'% to the Activation Fund'],
        ] as [$kind, $account, $category, $amount, $what]) {
            if (bccomp($amount, '0', 2) > 0) {
                DemoLedgerEntry::firstOrCreate(['idempotency_key' => "{$kind}:{$income->id}"], [
                    'from_account_id' => $wallet->id,
                    'to_account_id' => $account->id,
                    'category' => $category,
                    'amount' => $amount,
                    'source_user_id' => $income->source_user_id,
                    'circle_id' => $board?->circle_id ?? $income->circle_id,
                    'circle_membership_id' => $income->circle_membership_id,
                    'circle_position_id' => $position?->id,
                    'magic_table_position_id' => $seat?->id,
                    'description' => Str::limit("{$what} of {$income->reference()} ({$income->category->label()} {$income->amount})", 254, '…'),
                    'created_at' => $at ?? now(),
                ]);
            }
        }
    }

    /** Demo credits for a member who has no board yet. */
    public function giveCredits(string $key, User $member, float $amount, string $description): DemoLedgerEntry
    {
        return $this->transfer($key, $this->system(DemoAccountType::Issuer), $this->wallet($member), LedgerCategory::DemoCredit,
            number_format($amount, 2, '.', ''), null, null, $member, $description);
    }

    public function balance(DemoAccount $account): float
    {
        return round((float) DemoLedgerEntry::where('to_account_id', $account->id)->sum('amount')
            - (float) DemoLedgerEntry::where('from_account_id', $account->id)->sum('amount'), 2);
    }

    /**
     * @return array{balance: float, circle: float, table: float, referral: float, value_back: float, royalty: float, salary: float, other: float, received: float, held: float, company_fee: float, activation_share: float, net: float, activation_balance: float, circle_held: float}
     */
    public function summary(User $user): array
    {
        $wallet = $this->wallet($user);
        // Given demo credits are not income.
        $received = DemoLedgerEntry::where('to_account_id', $wallet->id)->where('category', '!=', LedgerCategory::DemoCredit)
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->toBase()->pluck('total', 'category')
            ->map(fn ($total) => (float) $total);
        $taken = DemoLedgerEntry::where('from_account_id', $wallet->id)->whereIn('category', [LedgerCategory::IncomeCompanyFee, LedgerCategory::IncomeActivationShare])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->toBase()->pluck('total', 'category')->map(fn ($total) => (float) $total);
        $companyFee = $taken->get(LedgerCategory::IncomeCompanyFee->value, 0.0);
        $activationShare = $taken->get(LedgerCategory::IncomeActivationShare->value, 0.0);

        $table = $received->get(LedgerCategory::MagicTableIncome->value, 0.0);
        $referral = $received->get(LedgerCategory::DirectReferralIncentive->value, 0.0);
        $valueBack = $received->get(LedgerCategory::ValueBackBonus->value, 0.0);
        $royalty = $received->get(LedgerCategory::Royalty->value, 0.0);
        $salary = $received->get(LedgerCategory::Salary->value, 0.0);
        $circle = $received->only(array_column(LedgerCategory::circleIncome(), 'value'))->sum();

        return [
            'balance' => $this->balance($wallet),
            'circle' => $circle,
            'referral' => $referral,
            'value_back' => $valueBack,
            'royalty' => $royalty,
            'salary' => $salary,
            'table' => $table,
            'other' => round($received->sum() - $circle - $table - $referral - $valueBack - $royalty - $salary, 2),
            'received' => (float) $received->sum(),
            'held' => $this->balance($this->hold($user)),
            // Main wallet (client 2026-12-05): total income, 5% Company, 10% Activation Fund, and what remains as the member's income
            'company_fee' => $companyFee,
            'activation_share' => $activationShare,
            'net' => round($received->sum() - $companyFee - $activationShare, 2),
            'activation_balance' => $this->balance($this->activationWallet($user)),
            'circle_held' => (float) DemoLedgerEntry::where('category', LedgerCategory::CircleIncomeHeld)
                ->whereHas('heldIncome', fn ($q) => $q->where('user_id', $user->id)->where('status', 'hold'))->sum('amount'),
        ];
    }

    /**
     * The latest amounts the member received. Given demo credits are not income.
     *
     * @return Collection<int, DemoLedgerEntry>
     */
    public function recentIncome(User $user, int $limit = 6): Collection
    {
        return DemoLedgerEntry::where('to_account_id', $this->wallet($user)->id)->where('category', '!=', LedgerCategory::DemoCredit)
            ->with(['circle', 'sourceUser:id,name'])->latest('id')->limit($limit)->get();
    }

    /**
     * A member's own movements, including their joining entry.
     *
     * @param  array{circle?: ?int, category?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function history(User $user, array $filters = []): LengthAwarePaginator
    {
        $accounts = [$this->wallet($user)->id, $this->hold($user)->id, $this->activationWallet($user)->id];

        return $this->filtered(DemoLedgerEntry::query()->where(fn (Builder $q) => $q
            ->whereIn('to_account_id', $accounts)
            ->orWhereIn('from_account_id', $accounts)
            ->orWhere(fn (Builder $own) => $own->where('source_user_id', $user->id)->where('category', LedgerCategory::JoinEntry->value))
        ), $filters);
    }

    /**
     * Everything that entered or left one account.
     *
     * @param  array{circle?: ?int, category?: ?string, from?: ?string, to?: ?string}  $filters
     */
    public function accountHistory(DemoAccount $account, array $filters = []): LengthAwarePaginator
    {
        return $this->filtered(DemoLedgerEntry::query()->where(fn (Builder $q) => $q
            ->where('to_account_id', $account->id)->orWhere('from_account_id', $account->id)
        ), $filters);
    }

    /**
     * Apply the screen filters and load everything a ledger row shows.
     *
     * @param  array{circle?: ?int, recycle?: ?int, category?: ?string, from?: ?string, to?: ?string, search?: ?string}  $filters
     */
    public function filter(Builder $query, array $filters): Builder
    {
        return $query
            ->with(['circle', 'membership.user:id,name', 'position', 'tablePosition.magicTable.user:id,name', 'sourceUser:id,name', 'fromAccount.user:id,name', 'toAccount.user:id,name', 'waiting'])
            ->when($filters['circle'] ?? null, fn (Builder $q, $level) => $q->whereHas('circle', fn ($c) => $c->where('level', $level)))
            // 0 is the first board, so this must not be skipped as "empty". Magic Table seats have no recycle.
            ->when(isset($filters['recycle']), fn (Builder $q) => $q->whereNull('magic_table_position_id')->whereHas('membership', fn ($m) => $m->where('recycle_no', $filters['recycle'])))
            ->when($filters['category'] ?? null, fn (Builder $q, $category) => $q->where('category', $category))
            ->when($filters['from'] ?? null, fn (Builder $q, $date) => $q->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $q, $date) => $q->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($filters['search'] ?? null, function (Builder $q, $search) {
                $matches = fn ($u) => $u->search($search);
                $q->where(fn (Builder $any) => $any->whereHas('sourceUser', $matches)->orWhereHas('membership.user', $matches)
                    ->orWhereHas('toAccount.user', $matches)->orWhereHas('fromAccount.user', $matches));
            });
    }

    private function filtered(Builder $query, array $filters): LengthAwarePaginator
    {
        return $this->filter($query, $filters)->latest('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    private function personal(User $user, DemoAccountType $type): DemoAccount
    {
        return DemoAccount::firstOrCreate(['code' => strtoupper($type->value).'-'.$user->id], ['type' => $type, 'user_id' => $user->id]);
    }
}
