<?php

namespace App\Services\Incentive;

use App\Enums\ActivationStatus;
use App\Enums\LedgerCategory;
use App\Enums\UserRole;
use App\Models\DemoAccount;
use App\Models\DirectReferralIncentivePayout;
use App\Models\DirectReferralIncentiveProgress;
use App\Models\DirectReferralIncentiveRun;
use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Shares part of the Club Fund equally among members with enough direct referrals (Poster p.29). DEMO CREDITS ONLY.
 *
 * Client decisions of 2026-12-04:
 *  - What a tier could not pay stays in the Club Fund and is added to the same tier's next pool.
 *  - Who has reached a tier once keeps it, also when a referral becomes inactive later.
 *  - An inactive or deleted member receives nothing. The root takes part like everybody else.
 */
class DirectReferralIncentiveService extends ClubFundDistribution
{
    use CountsActiveDirects;

    private const CHUNK = 500;

    protected function runs(): Builder
    {
        return DirectReferralIncentiveRun::query();
    }

    protected function obstacle(): ?string
    {
        return Setting::current()->is_enabled ? null : __('The Direct Referral Incentive is switched off.');
    }

    protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array
    {
        $settings = Setting::current();
        $this->recordQualifications($end);

        // Who takes part is read for all tiers before anything is paid.
        $directs = $this->activeDirectCounts($end);
        $achievers = array_map(fn (int $tier) => $this->achievers($tier, $settings->{"tier{$tier}_cap"}, $end), array_combine(Setting::TIERS, Setting::TIERS));

        $figures = [];
        $pools = $payments = '0.00';

        foreach ($settings->tiers() as $no => $tier) {
            $carried = $last?->carry_forward ? $last->unpaid($no) : '0.00';
            $pool = bcadd($this->percentOf($inflow, $tier['percent']), $carried, 2);
            $paid = $this->payTier($run, $fund, $no, $tier['cap'], $pool, $achievers[$no], $directs);

            $figures += ["carried{$no}" => $carried, "pool{$no}" => $pool, "eligible{$no}" => $achievers[$no]->count(), "paid{$no}" => $paid];
            $pools = bcadd($pools, $pool, 2);
            $payments = bcadd($payments, $paid, 2);
        }

        return $figures + [
            'distributable_amount' => $pools,
            'paid_total' => $payments,
            'unpaid_total' => bcsub($pools, $payments, 2),
            'carry_forward' => $settings->carry_forward_unpaid,
            'settings' => ['incentive_percent' => $settings->incentive_percent, 'tiers' => $settings->tiers()],
        ];
    }

    /**
     * @param  Collection<int, DirectReferralIncentiveProgress>  $achievers
     * @param  array<int, int>  $directs
     * @return string amount paid
     */
    private function payTier(DirectReferralIncentiveRun $run, DemoAccount $fund, int $tier, string $cap, string $pool, Collection $achievers, array $directs): string
    {
        $share = $achievers->isEmpty() ? '0.00' : bcdiv($pool, (string) $achievers->count(), 2);
        $total = '0.00';

        if (bccomp($share, '0', 2) <= 0) {
            return $total;
        }

        foreach ($achievers as $progress) {
            $room = bcsub($cap, $progress->earned_total, 2);
            $paid = bccomp($share, $room, 2) > 0 ? $room : $share;

            $entry = $this->wallets->transfer("referral-incentive:{$run->run_date}:{$tier}:{$progress->user_id}", $fund, $this->wallets->wallet($progress->user),
                LedgerCategory::DirectReferralIncentive, $paid, null, null, $progress->user, 'Direct Referral Incentive - '.Setting::RANKS[$tier]." Rank ({$run->run_date})");

            $progress->update(['earned_total' => bcadd($progress->earned_total, $paid, 2)]);

            DirectReferralIncentivePayout::create([
                'run_id' => $run->id,
                'user_id' => $progress->user_id,
                'ledger_entry_id' => $entry->id,
                'tier' => $tier,
                'direct_count_at_run' => $directs[$progress->user_id] ?? 0,
                'share_amount' => $share,
                'paid_amount' => $paid,
                'cap_remaining_after' => bcsub($room, $paid, 2),
            ]);
            $total = bcadd($total, $paid, 2);
        }

        return $total;
    }

    /**
     * Active members who reached the tier before the day ended and have not received its maximum.
     *
     * @return Collection<int, DirectReferralIncentiveProgress>
     */
    private function achievers(int $tier, string $cap, Carbon $end): Collection
    {
        return DirectReferralIncentiveProgress::with('user')->where('tier', $tier)
            ->where('qualified_at', '<', $end)
            ->where('earned_total', '<', $cap)
            ->whereHas('user', fn (Builder $q) => $q->listed()->whereIn('role', UserRole::sponsorValues())
                ->where('is_active', true)->where('activation_status', ActivationStatus::Active))
            ->orderBy('user_id')->get();
    }

    /**
     * Write down who has newly reached a tier. Called by every run, and before a member is deactivated: that is the only
     * moment a sponsor's number can fall, so no tier that was ever reached is missed.
     */
    public function recordQualifications(?Carbon $before = null, ?int $sponsorId = null): void
    {
        $counts = $this->activeDirectCounts($before, $sponsorId);

        foreach (Setting::current()->tiers() as $no => $tier) {
            $reached = array_keys(array_filter($counts, fn (int $count) => $count >= $tier['required']));

            foreach (array_chunk($reached, self::CHUNK) as $ids) {
                $new = array_diff($ids, DirectReferralIncentiveProgress::where('tier', $no)->whereIn('user_id', $ids)->pluck('user_id')->all());

                if (! $new) {
                    continue;
                }

                // Reached on the day the last needed referral was activated.
                DirectReferralIncentiveProgress::insert($this->activeDirects($before)->whereIn('sponsor_id', $new)
                    ->orderBy('activated_at')->orderBy('id')->get(['id', 'sponsor_id', 'activated_at'])->groupBy('sponsor_id')
                    ->map(fn ($directs, int $id) => [
                        'user_id' => $id, 'tier' => $no, 'earned_total' => '0.00',
                        'qualified_at' => $directs[$tier['required'] - 1]->activated_at ?? now(),
                        'created_at' => now(), 'updated_at' => now(),
                    ])->values()->all());
            }
        }
    }

    // ---- Screens

    /**
     * @return array{directs: int, earned: string, cap: string, tiers: array<int, array{required: int, cap: string, percent: string, earned: string, status: string, progress: int}>}
     */
    public function memberOverview(User $member): array
    {
        $settings = Setting::current();
        $directs = $this->activeDirectCounts(null, $member->id)[$member->id] ?? 0;
        $progress = DirectReferralIncentiveProgress::where('user_id', $member->id)->get()->keyBy('tier');
        $tiers = [];
        $total = '0.00';

        foreach ($settings->tiers() as $no => $tier) {
            $earned = $progress->get($no)?->earned_total ?? '0.00';
            $qualified = $progress->has($no) || $directs >= $tier['required'];
            $total = bcadd($total, $earned, 2);

            $tiers[$no] = $tier + [
                'earned' => $earned,
                'status' => match (true) {
                    ! $qualified => 'locked',
                    bccomp($earned, $tier['cap'], 2) >= 0 => 'cap_reached',
                    default => 'qualified',
                },
                'progress' => $qualified ? 100 : intdiv($directs * 100, $tier['required']),
            ];
        }

        return ['directs' => $directs, 'earned' => $total, 'cap' => $settings->totalCap(), 'tiers' => $tiers];
    }

    public function memberPayouts(User $member): LengthAwarePaginator
    {
        return DirectReferralIncentivePayout::with('run')->where('user_id', $member->id)->latest('id')->paginate(self::PER_PAGE);
    }

    /**
     * @return array{tiers: array<int, array{required: int, cap: string, qualified: int, capped: int, paid: string}>, paid: string, cap: string, capped: LengthAwarePaginator}
     */
    public function report(): array
    {
        $settings = Setting::current();
        $tiers = [];
        $total = '0.00';

        foreach ($settings->tiers() as $no => $tier) {
            $progress = fn () => DirectReferralIncentiveProgress::where('tier', $no);
            $paid = $this->money($progress()->sum('earned_total'));
            $total = bcadd($total, $paid, 2);
            $tiers[$no] = $tier + ['qualified' => $progress()->count(), 'capped' => $progress()->where('earned_total', '>=', $tier['cap'])->count(), 'paid' => $paid];
        }

        return [
            'tiers' => $tiers,
            'paid' => $total,
            'cap' => $settings->totalCap(),
            'capped' => DirectReferralIncentiveProgress::with('user:id,name,email')->selectRaw('user_id, SUM(earned_total) as received')
                ->groupBy('user_id')->havingRaw('SUM(earned_total) >= CAST(? AS DECIMAL(18,2))', [$settings->totalCap()])->orderBy('user_id')->paginate(self::PER_PAGE),
        ];
    }
}
