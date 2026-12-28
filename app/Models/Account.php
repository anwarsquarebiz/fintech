<?php

namespace App\Models;

use App\Enums\AccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Holds a balance in cents. Only the Ledger service may change it.
 */
class Account extends Model
{
    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'balance' => 0,
    ];

    /**
     * The attributes that are mass assignable. The balance is deliberately excluded.
     *
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'user_id',
    ];

    /**
     * Get the account representing money outside the platform.
     */
    public static function external(): self
    {
        return self::query()->where('type', AccountType::External)->sole();
    }

    /**
     * Get the account holding invested money that is not lent out.
     */
    public static function pool(): self
    {
        return self::query()->where('type', AccountType::Pool)->sole();
    }

    /**
     * Get the account holding withdrawals that an admin still has to send.
     */
    public static function withdrawals(): self
    {
        return self::query()->where('type', AccountType::Withdrawals)->sole();
    }

    /**
     * Get the admin's earnings account.
     */
    public static function platform(): self
    {
        return self::query()->where('type', AccountType::Platform)->sole();
    }

    /**
     * Get the user who owns the account.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the ledger entries of the account.
     *
     * @return HasMany<LedgerEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'balance' => 'integer',
        ];
    }
}
