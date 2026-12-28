<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

/**
 * Simple daily interest on the `principal`, at the `annual_rate`.
 *
 * Interest is held in `accrued_units` so that daily amounts are exact and
 * fractions of a cent carry over instead of being rounded away.
 */
trait AccruesDailyInterest
{
    /** 365 days x 10,000 basis points. */
    public const UNITS_PER_CENT = 3_650_000;

    /**
     * Get the interest earned up to today and not yet taken, in whole cents.
     */
    public function accruedCents(): int
    {
        return intdiv($this->accruedUnitsToToday(), self::UNITS_PER_CENT);
    }

    /**
     * Get the interest that will have been earned by a future date if the principal stays the same.
     */
    public function accruedCentsOn(Carbon $date): int
    {
        $days = max(0, (int) today()->diffInDays($date));

        return intdiv($this->accruedUnitsToToday() + $this->dailyUnits() * $days, self::UNITS_PER_CENT);
    }

    /**
     * Add the interest for each full day since the last accrual. Does not save.
     */
    public function accrueToToday(): void
    {
        $this->accrued_units = $this->accruedUnitsToToday();
        $this->last_accrued_on = today()->max($this->last_accrued_on);
    }

    /**
     * Remove whole cents from the accrued interest. Does not save.
     */
    public function deductAccruedCents(int $cents): void
    {
        $this->accrued_units -= $cents * self::UNITS_PER_CENT;
    }

    /**
     * Get the first monthly anniversary of the start date after today.
     */
    public function nextMonthlyDate(): Carbon
    {
        $months = 1;

        while ($this->started_on->copy()->addMonthsNoOverflow($months)->lte(today())) {
            $months++;
        }

        return $this->started_on->copy()->addMonthsNoOverflow($months);
    }

    /**
     * Get the accrued units including the days not yet recorded.
     */
    private function accruedUnitsToToday(): int
    {
        return $this->accrued_units + $this->dailyUnits() * $this->daysToAccrue();
    }

    /**
     * Get the units earned in one day.
     */
    private function dailyUnits(): int
    {
        return $this->principal * (int) round((float) $this->annual_rate * 100);
    }

    /**
     * Get the full days since the last accrual.
     */
    private function daysToAccrue(): int
    {
        return $this->last_accrued_on === null ? 0 : max(0, (int) $this->last_accrued_on->diffInDays(today()));
    }
}
