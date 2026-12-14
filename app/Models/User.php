<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ActivationStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     * `role`, `is_active`, `activation_status`, `wallet_address`, `referral_code`, `sponsor_id` and `join_sequence`
     * are intentionally NOT fillable, so they can never be set from user input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Default attribute values for new models.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'user',
        'is_active' => true,
        'activation_status' => 'pending',
    ];

    /**
     * Permanent identity: a member's sponsor, wallet and referral code never change once set,
     * and every wallet member except the root has a sponsor.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            foreach (['sponsor_id', 'wallet_address', 'referral_code'] as $field) {
                if ($user->getOriginal($field) !== null && $user->isDirty($field)) {
                    throw new DomainException("The {$field} of a member cannot be changed.");
                }
            }
        });

        static::saving(function (User $user) {
            if ($user->sponsor_id !== null && ($user->role === UserRole::Root || $user->sponsor_id === $user->id)) {
                throw new DomainException('This member cannot have that sponsor.');
            }

            if ($user->wallet_address !== null && $user->role === UserRole::User && $user->sponsor_id === null) {
                throw new DomainException('A wallet member must have a sponsor.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
            'wallet_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'activation_status' => ActivationStatus::class,
            'activated_at' => 'datetime',
            'join_sequence' => 'integer',
        ];
    }

    /** Direct sponsor (the member whose referral code was used). */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sponsor_id');
    }

    /** Members who joined with this member's referral code. */
    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'sponsor_id');
    }

    public function valueBackPayouts(): HasMany
    {
        return $this->hasMany(ValueBackBonusPayout::class);
    }

    public function royaltyPayouts(): HasMany
    {
        return $this->hasMany(RoyaltyPayout::class);
    }

    public function salaryPayouts(): HasMany
    {
        return $this->hasMany(SalaryPayout::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isRoot(): bool
    {
        return $this->role === UserRole::Root;
    }

    /** Paid the 5 demo USDT and entered Circle 1. */
    public function isActivated(): bool
    {
        return $this->activation_status === ActivationStatus::Active;
    }

    public function contactLabel(): string
    {
        // Email and phone are each optional for older or newer members (client 2026-12-11)
        return implode(' · ', array_filter([$this->email, $this->phone])) ?: '—';
    }

    /**
     * Accounts the admin has not deleted.
     *
     * @param  Builder<User>  $query
     */
    public function scopeListed(Builder $query): void
    {
        $query->whereNull('deleted_at');
    }

    /**
     * Find by user ID ("31" or "#31"), name, email or referral code.
     *
     * @param  Builder<User>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $id = ltrim(trim($term), '#');

        $query->where(fn (Builder $any) => $any->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orWhere('referral_code', 'like', "%{$term}%")
            ->when(ctype_digit($id), fn (Builder $q) => $q->orWhere('id', (int) $id)));
    }

    /**
     * Active members who may sponsor others (never the admin).
     *
     * @param  Builder<User>  $query
     */
    public function scopeSponsors(Builder $query): void
    {
        $query->where('is_active', true)->whereIn('role', UserRole::sponsorValues());
    }

    /**
     * Route name of the home dashboard for this user's role.
     */
    public function homeRoute(): string
    {
        return $this->isSuperAdmin() ? 'admin.dashboard' : 'dashboard';
    }

    public function circleMemberships(): HasMany
    {
        return $this->hasMany(CircleMembership::class);
    }

    public function circleEvents(): HasMany
    {
        return $this->hasMany(CircleEvent::class);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeRole(Builder $query, UserRole $role): void
    {
        $query->where('role', $role->value);
    }
}
