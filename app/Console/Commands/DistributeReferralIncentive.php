<?php

namespace App\Console\Commands;

use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Services\Incentive\DirectReferralIncentiveService;
use DomainException;
use Illuminate\Console\Command;

class DistributeReferralIncentive extends Command
{
    protected $signature = 'referral-incentive:distribute
        {--date= : Day to distribute (Y-m-d, India time). Default: yesterday}
        {--force : Show a finished day instead of refusing it. Nothing is paid twice}';

    protected $description = 'Share the Direct Referral Incentive of one day. Demo credits only';

    public function handle(DirectReferralIncentiveService $incentive): int
    {
        $date = $this->option('date');

        if ($date !== null && validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            $this->error('The date must look like 2026-12-04.');

            return self::INVALID;
        }

        try {
            $run = $incentive->distribute($date, (bool) $this->option('force'));
        } catch (DomainException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        $this->info($run->wasChanged() ? "Distributed {$run->run_date}." : "{$run->run_date} was already complete. Nothing was paid.");
        $this->table(['Tier', 'Pool', 'Achievers', 'Paid', 'Left'], array_map(
            fn (int $t) => [$t, $run->{"pool{$t}"}, $run->{"eligible{$t}"}, $run->{"paid{$t}"}, $run->unpaid($t)], Setting::TIERS));
        $this->line("New Club Fund money: {$run->inflow_amount}. Paid: {$run->paid_total}. Not paid: {$run->unpaid_total}. (demo USDT)");

        return self::SUCCESS;
    }
}
