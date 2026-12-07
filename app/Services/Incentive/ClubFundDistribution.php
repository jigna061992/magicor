<?php

namespace App\Services\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\IncentiveRunStatus;
use App\Models\Circle;
use App\Models\DemoAccount;
use App\Models\DemoLedgerEntry;
use App\Services\Wallet\DemoWalletService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * What every income from the Club Fund has in common: one run per day, in one transaction, and every Club Fund
 * amount is counted by exactly one run of each income. DEMO CREDITS ONLY.
 *
 * A day is a day in India (config magicor.incentive_timezone). Amounts are strings and BCMath, cut to two decimals,
 * so a run can never pay more than it has.
 */
abstract class ClubFundDistribution
{
    public const PER_PAGE = 20;

    public function __construct(protected readonly DemoWalletService $wallets)
    {
    }

    /** The runs of this income. */
    abstract protected function runs(): Builder;

    /**
     * Pay the members and return the figures to save on the run.
     *
     * @param  Model|null  $last  the completed run before this one
     * @param  string  $inflow  new Club Fund money, before this income's percentage is taken
     * @return array<string, mixed>
     */
    abstract protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array;

    /** Why nothing may be distributed now, or null. */
    protected function obstacle(): ?string
    {
        return null;
    }

    /** The last day that is over. */
    public function defaultDate(): string
    {
        return now(config('magicor.incentive_timezone'))->subDay()->toDateString();
    }

    /**
     * Distribute one day: either everything is paid or nothing.
     *
     * @param  string|null  $date  Y-m-d, already validated; null = yesterday
     * @param  bool  $force  a day that is already complete is returned instead of refused. Nothing is ever paid twice.
     * @param  string|null  $limit  the admin counts at most this much of the new Club Fund money (client 2026-12-07);
     *                             the rest stays in the Club Fund and the next run counts it. Null = all of it.
     */
    public function distribute(?string $date = null, bool $force = false, ?string $limit = null): Model
    {
        $day = $date ?? $this->defaultDate();
        $end = Carbon::createFromFormat('!Y-m-d', $day, config('magicor.incentive_timezone'))->addDay()->setTimezone(config('app.timezone'));

        if ($end->isFuture()) {
            throw new DomainException(__('This day is not over yet.'));
        }

        $startedAt = now();

        try {
            return DB::transaction(fn () => $this->run($day, $end, $force, $startedAt, $limit));
        } catch (DomainException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->recordFailure($day, $startedAt, $e);

            throw $e;
        }
    }

    private function run(string $day, Carbon $end, bool $force, Carbon $startedAt, ?string $limit): Model
    {
        // Same queue as joins, so the Club Fund cannot change meanwhile. Must be the first query, see MemberJoinService::join().
        Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->first();
        $fund = DemoAccount::lockForUpdate()->findOrFail($this->wallets->system(DemoAccountType::ClubFund)->id);

        $run = $this->runs()->where('run_date', $day)->first();
        $last = $this->completed()->orderByDesc('run_date')->first();

        if ($run?->status === IncentiveRunStatus::Completed) {
            return $force ? $run : throw new DomainException(__(':date has already been distributed.', ['date' => $run->dateLabel()]));
        }
        if ($obstacle = $this->obstacle()) {
            throw new DomainException($obstacle);
        }
        if ($last && $day < $last->run_date) {
            throw new DomainException(__('A later day (:date) has already been distributed and included this one.', ['date' => $last->dateLabel()]));
        }

        $available = $this->newInflow($fund, $end);
        $inflow = $limit !== null && bccomp($limit, $available, 2) < 0 ? bcadd($limit, '0', 2) : $available;
        $run ??= $this->runs()->make(['run_date' => $day]);
        $run->fill(['status' => IncentiveRunStatus::Completed, 'error_message' => null, 'started_at' => $startedAt])->save();
        $run->fill($this->pay($run, $last, $fund, $inflow, $end) + [
            'inflow_amount' => $inflow,
            'available_amount' => $limit !== null ? $available : null,
            'finished_at' => now(),
        ])->save();

        return $run;
    }

    /** The newest run, also when it failed. */
    public function lastRun(): ?Model
    {
        return $this->runs()->orderByDesc('run_date')->first();
    }

    /**
     * What the Club Fund still holds for this income: the rest of the last run, and its part of the money no run has counted.
     */
    public function kept(string $percent): string
    {
        $last = $this->completed()->orderByDesc('run_date')->first();
        $rest = ($last?->carry_forward ?? true) ? ($last?->unpaid_total ?? '0.00') : '0.00';

        return bcadd($rest, $this->percentOf($this->newInflow($this->wallets->system(DemoAccountType::ClubFund), now()->addSecond()), $percent), 2);
    }

    /** New Club Fund money the next run without a date would count (up to the end of its last complete period). */
    public function due(): string
    {
        $end = Carbon::createFromFormat('!Y-m-d', $this->defaultDate(), config('magicor.incentive_timezone'))->addDay()->setTimezone(config('app.timezone'));

        return $this->newInflow($this->wallets->system(DemoAccountType::ClubFund), $end);
    }

    private function completed(): Builder
    {
        return $this->runs()->where('status', IncentiveRunStatus::Completed);
    }

    /**
     * Club Fund money up to the end of the day that no earlier run has counted. A skipped night is made up by the next run.
     */
    private function newInflow(DemoAccount $fund, Carbon $end): string
    {
        $collected = DemoLedgerEntry::where('to_account_id', $fund->id)->where('created_at', '<', $end)->sum('amount');

        return bcsub($this->money($collected), $this->money($this->completed()->sum('inflow_amount')), 2);
    }

    private function recordFailure(string $day, Carbon $startedAt, Throwable $e): void
    {
        report($e);

        $run = $this->runs()->firstOrNew(['run_date' => $day]);

        if ($run->status !== IncentiveRunStatus::Completed) {
            $run->fill(['status' => IncentiveRunStatus::Failed, 'error_message' => Str::limit($e->getMessage(), 1000), 'started_at' => $startedAt, 'finished_at' => now()])->save();
        }
    }

    protected function percentOf(string $amount, string $percent): string
    {
        return bcdiv(bcmul($amount, $percent, 4), '100', 2);
    }

    /** SQL sums are strings in MySQL and numbers in SQLite. */
    protected function money(mixed $sum): string
    {
        return is_string($sum) ? bcadd($sum, '0', 2) : sprintf('%.2F', $sum);
    }
}
