<?php

namespace App\Models;

use App\Enums\LoanStatus;
use App\Models\Concerns\AccruesDailyInterest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An interest-only loan from the pool. The principal has no repayment date.
 * Only the LoanService may change it.
 */
class Loan extends Model
{
    use AccruesDailyInterest;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'principal' => 0,
        'accrued_units' => 0,
        'interest_due' => 0,
        'interest_paid' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'amount',
        'annual_rate',
        'status',
    ];

    /**
     * Get the borrower.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine if interest is still unpaid after its due date.
     */
    public function isOverdue(): bool
    {
        return $this->interest_due > 0;
    }

    /**
     * Get the amount, in cents, that closes the loan today.
     */
    public function payoffAmount(): int
    {
        return $this->principal + $this->interest_due + $this->accruedCents();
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
            'status' => LoanStatus::class,
            'reviewed_at' => 'datetime',
            'started_on' => 'date',
            'last_accrued_on' => 'date',
            'next_due_on' => 'date',
            'accrued_units' => 'integer',
            'interest_due' => 'integer',
            'interest_paid' => 'integer',
            'closed_at' => 'datetime',
        ];
    }
}
