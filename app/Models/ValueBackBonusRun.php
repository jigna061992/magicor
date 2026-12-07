<?php

namespace App\Models;

use App\Enums\IncentiveRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The Value Back Bonus of one day. `run_date` stays a plain Y-m-d string: it is a day in the incentive's time zone.
 */
class ValueBackBonusRun extends Model
{
    protected $guarded = [];   // written only by ValueBackBonusService

    protected function casts(): array
    {
        return [
            'status' => IncentiveRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ] + array_fill_keys(['inflow_amount', 'available_amount', 'carried', 'pool', 'paid_total', 'unpaid_total'], 'decimal:2');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(ValueBackBonusPayout::class, 'run_id');
    }

    public function dateLabel(): string
    {
        return Carbon::parse($this->run_date)->format('d M Y');
    }
}
