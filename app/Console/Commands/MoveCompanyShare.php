<?php

namespace App\Console\Commands;

use App\Services\Incentive\CompanyShareService;
use DomainException;
use Illuminate\Console\Command;

class MoveCompanyShare extends Command
{
    protected $signature = 'company-share:move';

    protected $description = 'Move the company share of new Club Fund money up to yesterday (India time). Demo credits only';

    public function handle(CompanyShareService $company): int
    {
        try {
            $run = $company->distribute();
        } catch (DomainException $e) {
            $this->warn($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$run->run_date}: {$run->paid_total} of {$run->inflow_amount} demo USDT moved to the Company Account.");

        return self::SUCCESS;
    }
}
