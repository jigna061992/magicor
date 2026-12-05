<?php

namespace App\Console\Commands;

use App\Services\Incentive\RoyaltyService;
use DomainException;
use Illuminate\Console\Command;

class DistributeRoyalty extends Command
{
    protected $signature = 'royalty:distribute
        {--date= : Any day of the week to distribute (Y-m-d, India time). Default: the last complete week}
        {--force : Show a finished week instead of refusing it. Nothing is paid twice}';

    protected $description = 'Share the royalty of one week (Monday to Sunday). Demo credits only';

    public function handle(RoyaltyService $royalty): int
    {
        $date = $this->option('date');

        if ($date !== null && validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            $this->error('The date must look like 2026-12-06.');

            return self::INVALID;
        }

        try {
            $run = $royalty->distribute($date, (bool) $this->option('force'));
        } catch (DomainException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        $this->info($run->wasChanged() ? "Distributed the week to {$run->run_date}." : "The week to {$run->run_date} was already complete. Nothing was paid.");
        $this->table(['Royalty', 'Pool', 'Members', 'Paid', 'Left'], array_map(
            fn (int $no) => [$no, $run->{"pool{$no}"}, $run->{"eligible{$no}"}, $run->{"paid{$no}"}, $run->unpaid($no)], array_keys(config('magicor.royalty'))));
        $this->line("New Club Fund money: {$run->inflow_amount}. Paid: {$run->paid_total}. Kept for the next week: {$run->unpaid_total}. (demo USDT)");

        return self::SUCCESS;
    }
}
