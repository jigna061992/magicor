<?php

namespace App\Services\Incentive;

use App\Enums\ActivationStatus;
use App\Enums\LedgerCategory;
use App\Enums\UserRole;
use App\Models\DemoAccount;
use App\Models\User;
use App\Models\ValueBackBonusPayout;
use App\Models\ValueBackBonusRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * 5% of the Club Fund, shared equally among all members whose activation is 10 days old, up to 10 each (Poster p.32).
 * No referral is needed. DEMO CREDITS ONLY.
 *
 * The poster does not say how often it is shared or what happens to the rest. Both follow the client's decisions for the
 * Direct Referral Incentive (2026-12-04): every day, only new money, and what is not paid goes to the next run.
 */
class ValueBackBonusService extends ClubFundDistribution
{
    public function cap(): string
    {
        return $this->money((string) config('magicor.value_back.max_per_member'));
    }

    protected function runs(): Builder
    {
        return ValueBackBonusRun::query();
    }

    protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array
    {
        $carried = $last?->unpaid_total ?? '0.00';
        $pool = bcadd($this->percentOf($inflow, (string) config('magicor.club_fund_shares')['Value Back Bonus']), $carried, 2);
        $members = $this->receivers($end);
        $share = $members->isEmpty() ? '0.00' : bcdiv($pool, (string) $members->count(), 2);
        $total = '0.00';

        if (bccomp($share, '0', 2) > 0) {
            foreach ($members as $member) {
                $room = bcsub($this->cap(), $this->money($member->value_back_received ?? '0'), 2);
                $paid = bccomp($share, $room, 2) > 0 ? $room : $share;

                $entry = $this->wallets->transfer("value-back:{$run->run_date}:{$member->id}", $fund, $this->wallets->wallet($member),
                    LedgerCategory::ValueBackBonus, $paid, null, null, $member, "Value Back Bonus ({$run->run_date})");

                ValueBackBonusPayout::create([
                    'run_id' => $run->id,
                    'user_id' => $member->id,
                    'ledger_entry_id' => $entry->id,
                    'share_amount' => $share,
                    'paid_amount' => $paid,
                    'cap_remaining_after' => bcsub($room, $paid, 2),
                ]);
                $total = bcadd($total, $paid, 2);
            }
        }

        return [
            'carried' => $carried,
            'pool' => $pool,
            'eligible' => $members->count(),
            'paid_total' => $total,
            'unpaid_total' => bcsub($pool, $total, 2),
        ];
    }

    /**
     * Active members whose 10 days were over before the day ended and who have not received the maximum.
     *
     * @return Collection<int, User>
     */
    private function receivers(Carbon $end): Collection
    {
        return User::query()->listed()->whereIn('role', UserRole::sponsorValues())
            ->where('is_active', true)->where('activation_status', ActivationStatus::Active)
            ->where('activated_at', '<', $end->copy()->subDays(config('magicor.value_back.wait_days')))
            ->withSum('valueBackPayouts as value_back_received', 'paid_amount')
            ->orderBy('id')->get()
            ->filter(fn (User $member) => bccomp($this->money($member->value_back_received ?? '0'), $this->cap(), 2) < 0)->values();
    }

    /**
     * @return array{received: string, cap: string, percent: int, starts_at: ?Carbon, status: string}
     */
    public function memberOverview(User $member): array
    {
        $received = $this->money($member->valueBackPayouts()->sum('paid_amount'));
        $startsAt = $member->activated_at?->copy()->addDays(config('magicor.value_back.wait_days'))->setTimezone(config('magicor.incentive_timezone'));

        return [
            'received' => $received,
            'cap' => $this->cap(),
            'percent' => min(100, (int) bcdiv(bcmul($received, '100', 2), $this->cap(), 0)),
            'starts_at' => $startsAt,
            'status' => match (true) {
                bccomp($received, $this->cap(), 2) >= 0 => 'cap_reached',
                ! $startsAt || $startsAt->isFuture() => 'waiting',
                default => 'running',
            },
        ];
    }

    public function memberPayouts(User $member): LengthAwarePaginator
    {
        return $member->valueBackPayouts()->with('run')->latest('id')->paginate(self::PER_PAGE);
    }

    /**
     * @return array{paid: string, members: int, capped: int}
     */
    public function totals(): array
    {
        return [
            'paid' => $this->money(ValueBackBonusPayout::sum('paid_amount')),
            'members' => ValueBackBonusPayout::distinct('user_id')->count('user_id'),
            'capped' => ValueBackBonusPayout::where('cap_remaining_after', '<=', 0)->distinct('user_id')->count('user_id'),
        ];
    }
}
