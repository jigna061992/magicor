<?php

namespace App\Models;

use App\Enums\MembershipSource;
use App\Enums\MembershipStatus;
use App\Enums\PositionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One board of a user in a circle (recycle_no 0 = first board). SIMULATION ONLY.
 */
class CircleMembership extends Model
{
    protected $fillable = [
        'user_id', 'circle_id', 'recycle_no', 'status', 'started_via',
        'parent_membership_id', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'recycle_no' => 'integer',
            'status' => MembershipStatus::class,
            'started_via' => MembershipSource::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_membership_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(CirclePosition::class)->orderBy('position_no');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CircleEvent::class);
    }

    public function isActive(): bool
    {
        return $this->status === MembershipStatus::Active;
    }

    public function hasPendingRules(): bool
    {
        return $this->positions->contains(fn (CirclePosition $p) => $p->status === PositionStatus::RulePending);
    }

    /**
     * State of each seat for the round board: filled, next (fills with the next ID), pending or empty.
     *
     * @return array<int, string>
     */
    public function seatStates(): array
    {
        $next = $this->positions->first(fn (CirclePosition $p) => $p->isAvailable())?->position_no;

        return $this->positions->mapWithKeys(fn (CirclePosition $p) => [$p->position_no => match (true) {
            $p->status === PositionStatus::RulePending => 'pending',
            ! $p->isAvailable() => 'filled',
            $p->position_no === $next => 'next',
            default => 'empty',
        }])->all();
    }

    public function boardLabel(): string
    {
        return $this->recycle_no === 0 ? 'First board' : 'Recycle '.$this->recycle_no;
    }
}
