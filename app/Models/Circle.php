<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Circle extends Model
{
    public const FIRST_LEVEL = 1;
    public const LAST_LEVEL = 15;
    public const POSITIONS = 3;

    protected $fillable = ['level', 'name', 'amount'];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CircleMembership::class);
    }

    public function isLast(): bool
    {
        return $this->level >= self::LAST_LEVEL;
    }
}
