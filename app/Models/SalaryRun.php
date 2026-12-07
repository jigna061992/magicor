<?php

namespace App\Models;

use App\Enums\IncentiveRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The salary of one month. `run_date` is its last day, as a plain Y-m-d string in the incentive's time zone.
 */
class SalaryRun extends Model
{
    protected $guarded = [];   // written only by SalaryService

    protected function casts(): array
    {
        return [
            'status' => IncentiveRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ] + array_fill_keys([
            'inflow_amount', 'available_amount', 'distributable_amount', 'paid_total', 'unpaid_total',
            'carried1', 'carried2', 'pool1', 'pool2', 'paid1', 'paid2',
        ], 'decimal:2');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(SalaryPayout::class, 'run_id');
    }

    /** What is left of one salary's pool. */
    public function unpaid(int $no): string
    {
        return bcsub($this->{"pool{$no}"}, $this->{"paid{$no}"}, 2);
    }

    public function dateLabel(): string
    {
        return Carbon::parse($this->run_date)->format('F Y');
    }
}
