<?php

namespace App\Models;

use App\Enums\IncentiveRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The distribution of one day. `run_date` stays a plain Y-m-d string: it is a day in the incentive's time zone.
 */
class DirectReferralIncentiveRun extends Model
{
    protected $guarded = [];   // written only by DirectReferralIncentiveService

    protected function casts(): array
    {
        return [
            'status' => IncentiveRunStatus::class,
            'carry_forward' => 'boolean',
            'settings' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ] + array_fill_keys([
            'inflow_amount', 'available_amount', 'distributable_amount', 'paid_total', 'unpaid_total',
            'carried1', 'carried2', 'carried3', 'pool1', 'pool2', 'pool3', 'paid1', 'paid2', 'paid3',
        ], 'decimal:2');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(DirectReferralIncentivePayout::class, 'run_id');
    }

    /** What is left of a tier's pool. */
    public function unpaid(int $tier): string
    {
        return bcsub($this->{"pool{$tier}"}, $this->{"paid{$tier}"}, 2);
    }

    public function dateLabel(): string
    {
        return Carbon::parse($this->run_date)->format('d M Y');
    }
}
