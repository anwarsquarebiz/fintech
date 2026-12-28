<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use App\Models\Concerns\AccruesDailyInterest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money a user placed in the pool, on the terms that applied that day.
 * Only the InvestmentService may change it.
 */
class Investment extends Model
{
    use AccruesDailyInterest {
        accrueToToday as private accrueReturnsToToday;
    }

    /** 365 days x 100 percent x 1,000,000, as the sponsor rate has six decimals. */
    public const COMMISSION_UNITS_PER_CENT = 36_500_000_000;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'accrued_units' => 0,
        'returns_paid' => 0,
        'commission_units' => 0,
        'commission_paid' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'amount',
        'principal',
        'annual_rate',
        'sponsor_rate',
        'started_on',
        'locked_until',
        'last_accrued_on',
        'next_payout_on',
    ];

    /**
     * Get the investor.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin who added the investment for the investor, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Get the withdrawal requests for the investment.
     *
     * @return HasMany<InvestmentWithdrawal, $this>
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(InvestmentWithdrawal::class);
    }

    /**
     * Determine if the lock period is still running.
     */
    public function isLocked(): bool
    {
        return today()->lt($this->locked_until);
    }

    /**
     * Add the returns and commission for each full day since the last accrual. Does not save.
     */
    public function accrueToToday(): void
    {
        $this->commission_units = $this->commissionUnitsToToday();
        $this->accrueReturnsToToday();
    }

    /**
     * Get the sponsor's commission earned up to today and not yet paid, in whole cents.
     */
    public function accruedCommissionCents(): int
    {
        return intdiv($this->commissionUnitsToToday(), self::COMMISSION_UNITS_PER_CENT);
    }

    /**
     * Get the commission units including the days not yet recorded.
     * Nothing is earned while the investor has no sponsor.
     */
    private function commissionUnitsToToday(): int
    {
        if ($this->user?->sponsor_id === null) {
            return $this->commission_units;
        }

        $rateInMillionths = (int) round((float) $this->sponsor_rate * 1_000_000);

        return $this->commission_units + $this->principal * $rateInMillionths * $this->daysToAccrue();
    }

    /**
     * Get the principal, in cents, that no open withdrawal request claims.
     */
    public function withdrawablePrincipal(): int
    {
        return $this->principal - (int) $this->withdrawals()->whereIn('status', WithdrawalStatus::open())->sum('amount');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'principal' => 'integer',
            'annual_rate' => 'decimal:2',
            'sponsor_rate' => 'decimal:6',
            'started_on' => 'date',
            'locked_until' => 'date',
            'last_accrued_on' => 'date',
            'next_payout_on' => 'date',
            'accrued_units' => 'integer',
            'returns_paid' => 'integer',
            'commission_units' => 'integer',
            'commission_paid' => 'integer',
            'closed_at' => 'datetime',
            'recorded_by' => 'integer',
        ];
    }
}
