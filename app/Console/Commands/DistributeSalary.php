<?php

namespace App\Console\Commands;

use App\Services\Incentive\SalaryService;
use DomainException;
use Illuminate\Console\Command;

class DistributeSalary extends Command
{
    protected $signature = 'salary:distribute
        {--date= : Any day of the month to distribute (Y-m-d, India time). Default: the last complete month}
        {--force : Show a finished month instead of refusing it. Nothing is paid twice}';

    protected $description = 'Share the salary of one calendar month. Demo credits only';

    public function handle(SalaryService $salary): int
    {
        $date = $this->option('date');

        if ($date !== null && validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            $this->error('The date must look like 2026-12-31.');

            return self::INVALID;
        }

        try {
            $run = $salary->distribute($date, (bool) $this->option('force'));
        } catch (DomainException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        $this->info($run->wasChanged() ? "Distributed the month to {$run->run_date}." : "The month to {$run->run_date} was already complete. Nothing was paid.");
        $this->table(['Salary', 'Pool', 'Members', 'Paid', 'Left'], array_map(
            fn (int $no) => [$no, $run->{"pool{$no}"}, $run->{"eligible{$no}"}, $run->{"paid{$no}"}, $run->unpaid($no)], array_keys(config('magicor.salary'))));
        $this->line("New Club Fund money: {$run->inflow_amount}. Paid: {$run->paid_total}. Kept for the next month: {$run->unpaid_total}. (demo USDT)");

        return self::SUCCESS;
    }
}
