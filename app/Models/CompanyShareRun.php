<?php

namespace App\Models;

use App\Enums\IncentiveRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The company's share of the Club Fund for one day. `run_date` stays a plain Y-m-d string.
 */
class CompanyShareRun extends Model
{
    protected $guarded = [];   // written only by CompanyShareService

    protected function casts(): array
    {
        return [
            'status' => IncentiveRunStatus::class,
            'inflow_amount' => 'decimal:2',
            'available_amount' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function dateLabel(): string
    {
        return Carbon::parse($this->run_date)->format('d M Y');
    }
}
