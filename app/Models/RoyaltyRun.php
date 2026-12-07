<?php

namespace App\Models;

use App\Enums\IncentiveRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The royalty of one week. `run_date` is the Sunday that ends it, as a plain Y-m-d string in the incentive's time zone.
 */
class RoyaltyRun extends Model
{
    protected $guarded = [];   // written only by RoyaltyService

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
        return $this->hasMany(RoyaltyPayout::class, 'run_id');
    }

    /** What is left of one royalty's pool. */
    public function unpaid(int $no): string
    {
        return bcsub($this->{"pool{$no}"}, $this->{"paid{$no}"}, 2);
    }

    /** "30 Nov – 06 Dec 2026" */
    public function dateLabel(): string
    {
        $sunday = Carbon::parse($this->run_date);

        return $sunday->copy()->subDays(6)->format('d M').' – '.$sunday->format('d M Y');
    }
}
