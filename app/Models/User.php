<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountType;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
    ];

    /**
     * The attributes that are mass assignable. The role is deliberately excluded.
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Give every sponsor a referral code.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->hasRole(UserRole::Sponsor) && $user->referral_code === null) {
                $user->referral_code = self::generateReferralCode();
            }
        });
    }

    /**
     * Generate a referral code that no other sponsor uses.
     */
    private static function generateReferralCode(): string
    {
        do {
            $referralCode = Str::upper(Str::random(8));
        } while (self::query()->where('referral_code', $referralCode)->exists());

        return $referralCode;
    }

    /**
     * Get the sponsor who referred the user.
     *
     * @return BelongsTo<User, $this>
     */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sponsor_id');
    }

    /**
     * Get the user's wallet, opening it on first use.
     */
    public function wallet(): Account
    {
        return Account::query()->firstOrCreate(['type' => AccountType::Wallet, 'user_id' => $this->id]);
    }

    /**
     * Get the user's investments.
     *
     * @return HasMany<Investment, $this>
     */
    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    /**
     * Get the user's payments for new investments.
     *
     * @return HasMany<InvestmentPayment, $this>
     */
    public function investmentPayments(): HasMany
    {
        return $this->hasMany(InvestmentPayment::class);
    }

    /**
     * Get the user's withdrawals to a USDT address.
     *
     * @return HasMany<WalletWithdrawal, $this>
     */
    public function walletWithdrawals(): HasMany
    {
        return $this->hasMany(WalletWithdrawal::class);
    }

    /**
     * Get the user's loans.
     *
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Determine if the user has a loan they are still paying off.
     */
    public function hasActiveLoan(): bool
    {
        return $this->loans()->where('status', LoanStatus::Active)->exists();
    }

    /**
     * Determine if the user sees loans: when borrowing is on, or while a customer still owes money.
     * Sponsors never do.
     */
    public function seesLoans(): bool
    {
        if (config('platform.borrowing_enabled')) {
            return $this->hasRole(UserRole::Admin, UserRole::User);
        }

        return $this->hasRole(UserRole::User) && $this->loans()->whereIn('status', LoanStatus::open())->exists();
    }

    /**
     * Determine if the user can have investments. Sponsors invest on the same terms as customers.
     */
    public function canInvest(): bool
    {
        return $this->hasRole(UserRole::User, UserRole::Sponsor);
    }

    /**
     * Get the users referred by this sponsor.
     *
     * @return HasMany<User, $this>
     */
    public function referredUsers(): HasMany
    {
        return $this->hasMany(User::class, 'sponsor_id');
    }

    /**
     * Determine if the user has any of the given roles.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
