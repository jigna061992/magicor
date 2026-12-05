<?php

namespace App\Services\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\CompanyShareRun;
use App\Models\DemoAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The 5% of the Club Fund that the posters leave open goes to the Company Account (client 2026-12-03 and 2026-12-04),
 * every night from the new money. DEMO CREDITS ONLY.
 */
class CompanyShareService extends ClubFundDistribution
{
    protected function runs(): Builder
    {
        return CompanyShareRun::query();
    }

    protected function pay(Model $run, ?Model $last, DemoAccount $fund, string $inflow, Carbon $end): array
    {
        $share = $this->percentOf($inflow, (string) config('magicor.company_account_percent'));

        if (bccomp($share, '0', 2) > 0) {
            $this->wallets->transfer("company-share:{$run->run_date}", $fund, $this->wallets->system(DemoAccountType::Company),
                LedgerCategory::CompanyShare, $share, null, null, null, "Company share of the Club Fund ({$run->run_date})");
        }

        return ['paid_total' => $share];
    }
}
