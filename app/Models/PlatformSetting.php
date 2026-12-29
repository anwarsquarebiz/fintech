<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single row of admin-configurable settings. Rates and shares are
 * percentages. The minimum investment and borrowing limit are in cents.
 */
class PlatformSetting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'investor_rate',
        'investor_rate_cap',
        'borrower_rate',
        'borrower_rate_cap',
        'sponsor_share',
        'investment_lock_days',
        'minimum_investment',
        'borrowing_limit',
    ];

    /**
     * Get the settings row created by the migration.
     */
    public static function current(): self
    {
        return self::query()->sole();
    }

    /**
     * Get the least an investor can invest, in whole dollars.
     */
    public function minimumInvestmentDollars(): int
    {
        return intdiv($this->minimum_investment, 100);
    }

    /**
     * Get the yearly rate sponsors earn on their users' investments, which is
     * their share of the difference between the borrower and investor rates.
     */
    public function sponsorRate(): float
    {
        $spread = max(0, (float) $this->borrower_rate - (float) $this->investor_rate);

        return round($spread * (float) $this->sponsor_share / 100, 6);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'investor_rate' => 'decimal:2',
            'investor_rate_cap' => 'decimal:2',
            'borrower_rate' => 'decimal:2',
            'borrower_rate_cap' => 'decimal:2',
            'sponsor_share' => 'decimal:2',
            'investment_lock_days' => 'integer',
            'minimum_investment' => 'integer',
            'borrowing_limit' => 'integer',
        ];
    }
}
