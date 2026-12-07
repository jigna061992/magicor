<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The rules of the Direct Referral Incentive: one row, edited by the admin.
 */
class DirectReferralIncentiveSetting extends Model
{
    public const TIERS = [1, 2, 3];

    /** Rank names of the client's "Direct Referral Incentive" poster (2026-12-06). */
    public const RANKS = [1 => 'Star', 2 => 'Silver Star', 3 => 'Super Star'];

    public static function rank(int $tier): string
    {
        return __(':rank Rank', ['rank' => self::RANKS[$tier] ?? $tier]);
    }

    /** Poster p.29. */
    protected $attributes = [
        'is_enabled' => true, 'carry_forward_unpaid' => true, 'incentive_percent' => '50.00',
        'tier1_percent' => '10.00', 'tier1_required_directs' => 1, 'tier1_cap' => '25.00',
        'tier2_percent' => '20.00', 'tier2_required_directs' => 5, 'tier2_cap' => '175.00',
        'tier3_percent' => '20.00', 'tier3_required_directs' => 15, 'tier3_cap' => '400.00',
    ];

    protected $fillable = [
        'is_enabled', 'carry_forward_unpaid', 'incentive_percent',
        'tier1_percent', 'tier1_required_directs', 'tier1_cap',
        'tier2_percent', 'tier2_required_directs', 'tier2_cap',
        'tier3_percent', 'tier3_required_directs', 'tier3_cap',
    ];

    protected function casts(): array
    {
        $casts = ['is_enabled' => 'boolean', 'carry_forward_unpaid' => 'boolean', 'incentive_percent' => 'decimal:2'];

        foreach (self::TIERS as $t) {
            $casts += ["tier{$t}_percent" => 'decimal:2', "tier{$t}_required_directs" => 'integer', "tier{$t}_cap" => 'decimal:2'];
        }

        return $casts;
    }

    /** The saved rules, or the poster's when nobody has changed them yet. */
    public static function current(): self
    {
        return self::query()->orderBy('id')->first() ?? new self;
    }

    /**
     * @return array<int, array{percent: string, required: int, cap: string}>
     */
    public function tiers(): array
    {
        $tiers = [];

        foreach (self::TIERS as $t) {
            $tiers[$t] = [
                'name' => self::RANKS[$t],
                'percent' => $this->{"tier{$t}_percent"},
                'required' => $this->{"tier{$t}_required_directs"},
                'cap' => $this->{"tier{$t}_cap"},
            ];
        }

        return $tiers;
    }

    /** The most one member can ever receive. */
    public function totalCap(): string
    {
        return array_reduce($this->tiers(), fn (string $sum, array $tier) => bcadd($sum, $tier['cap'], 2), '0.00');
    }
}
