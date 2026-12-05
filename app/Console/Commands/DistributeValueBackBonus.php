<?php

namespace App\Console\Commands;

use App\Services\Incentive\ValueBackBonusService;
use DomainException;
use Illuminate\Console\Command;

class DistributeValueBackBonus extends Command
{
    protected $signature = 'value-back:distribute
        {--date= : Day to distribute (Y-m-d, India time). Default: yesterday}
        {--force : Show a finished day instead of refusing it. Nothing is paid twice}';

    protected $description = 'Share the Value Back Bonus of one day. Demo credits only';

    public function handle(ValueBackBonusService $bonus): int
    {
        $date = $this->option('date');

        if ($date !== null && validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            $this->error('The date must look like 2026-12-04.');

            return self::INVALID;
        }

        try {
            $run = $bonus->distribute($date, (bool) $this->option('force'));
        } catch (DomainException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        $this->info($run->wasChanged() ? "Distributed {$run->run_date}." : "{$run->run_date} was already complete. Nothing was paid.");
        $this->line("New Club Fund money: {$run->inflow_amount}. Pool: {$run->pool}. Members: {$run->eligible}. Paid: {$run->paid_total}. Kept for the next run: {$run->unpaid_total}. (demo USDT)");

        return self::SUCCESS;
    }
}
