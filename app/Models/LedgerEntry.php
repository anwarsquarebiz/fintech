<?php

namespace App\Models;

use App\Enums\LedgerTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A change to one account, in cents. Positive amounts are money in.
 */
class LedgerEntry extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'account_id',
        'amount',
        'balance_after',
    ];

    /**
     * Get the transaction the entry belongs to.
     *
     * @return BelongsTo<LedgerTransaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class, 'ledger_transaction_id');
    }

    /**
     * Get the entry as shown in a wallet history.
     *
     * @return array{id: int, type: LedgerTransactionType, amount: int, balance_after: int, created_at: mixed}
     */
    public function forWallet(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->transaction->type,
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'created_at' => $this->created_at,
        ];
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
            'balance_after' => 'integer',
        ];
    }
}
