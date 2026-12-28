<?php

namespace App\Services;

use App\Enums\LedgerTransactionType;
use App\Enums\WithdrawalStatus;
use App\Exceptions\InsufficientFundsException;
use App\Models\Account;
use App\Models\Investment;
use App\Models\InvestmentWithdrawal;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All amounts are in cents.
 */
class InvestmentService
{
    public function __construct(private Ledger $ledger, private WalletWithdrawalService $walletWithdrawals) {}

    /**
     * Invest a new payment from the user on today's terms. It does not pass through the wallet.
     */
    public function open(User $user, int $amount, ?string $paymentReference = null): Investment
    {
        $investment = DB::transaction(function () use ($user, $amount, $paymentReference): Investment {
            $investment = $this->create($user, $amount, Account::external());
            $investment->payment_reference = $paymentReference;
            $investment->save();

            return $investment;
        });

        $this->payApprovedWithdrawals();

        return $investment;
    }

    /**
     * Invest money from the user's wallet on today's terms.
     *
     * @throws InsufficientFundsException
     */
    public function reinvest(User $user, int $amount): Investment
    {
        $investment = DB::transaction(fn (): Investment => $this->create($user, $amount, $user->wallet()));

        $this->payApprovedWithdrawals();

        return $investment;
    }

    /**
     * Invest on behalf of a user. With a payment reference, the money arrived
     * outside the app. Otherwise the wallet pays.
     * The investment earns from the day the money was received, or from today.
     *
     * @throws InsufficientFundsException
     */
    public function openByAdmin(User $user, int $amount, User $admin, string $note, ?string $paymentReference = null, ?Carbon $receivedOn = null): Investment
    {
        $investment = DB::transaction(function () use ($user, $amount, $admin, $note, $paymentReference, $receivedOn): Investment {
            $source = $paymentReference === null ? $user->wallet() : Account::external();

            $investment = $this->create($user, $amount, $source, $receivedOn);
            $investment->recorded_by = $admin->id;
            $investment->payment_reference = $paymentReference;
            $investment->admin_note = $note;
            $investment->save();

            $this->processReturns($investment);

            return $investment->refresh();
        });

        $this->payApprovedWithdrawals();

        return $investment;
    }

    /**
     * Ask to take money out of an unlocked investment. With an address, the money
     * is sent there once it is released. Otherwise it stays in the wallet.
     *
     * @throws ValidationException
     */
    public function requestWithdrawal(Investment $investment, int $amount, ?string $usdtAddress = null): InvestmentWithdrawal
    {
        return DB::transaction(function () use ($investment, $amount, $usdtAddress): InvestmentWithdrawal {
            $investment = Investment::query()->lockForUpdate()->findOrFail($investment->id);

            if ($investment->isLocked()) {
                throw ValidationException::withMessages([
                    'amount' => "This investment is locked until {$investment->locked_until->format('j M Y')}.",
                ]);
            }

            if ($amount > $investment->withdrawablePrincipal()) {
                throw ValidationException::withMessages(['amount' => 'This is more than you can withdraw from this investment.']);
            }

            return $investment->withdrawals()->create([
                'amount' => $amount,
                'usdt_address' => $usdtAddress,
                'status' => WithdrawalStatus::Pending,
            ]);
        });
    }

    /**
     * Approve a withdrawal. It is paid now if the pool has the cash, or queued.
     *
     * @throws ValidationException
     */
    public function approveWithdrawal(InvestmentWithdrawal $withdrawal, User $admin): void
    {
        $this->review($withdrawal, $admin, WithdrawalStatus::Approved);

        $this->payApprovedWithdrawals();
    }

    /**
     * Reject a withdrawal. The money stays invested.
     *
     * @throws ValidationException
     */
    public function rejectWithdrawal(InvestmentWithdrawal $withdrawal, User $admin, string $reason): void
    {
        $this->review($withdrawal, $admin, WithdrawalStatus::Rejected, $reason);
    }

    /**
     * Pay approved withdrawals, oldest request first, until the pool runs short.
     */
    public function payApprovedWithdrawals(): void
    {
        DB::transaction(function (): void {
            $withdrawals = InvestmentWithdrawal::query()
                ->where('status', WithdrawalStatus::Approved)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($withdrawals as $withdrawal) {
                try {
                    $this->pay($withdrawal);
                } catch (InsufficientFundsException) {
                    // Later requests must not overtake this one, even if they are smaller.
                    return;
                }
            }
        });
    }

    /**
     * Add the returns earned up to today, and pay them out if the month is complete.
     * Running this more than once a day changes nothing.
     */
    public function processReturns(Investment $investment): void
    {
        DB::transaction(function () use ($investment): void {
            $investment = Investment::query()->lockForUpdate()->findOrFail($investment->id);

            if ($investment->closed_at !== null) {
                return;
            }

            $investment->accrueToToday();

            if (today()->gte($investment->next_payout_on)) {
                $this->payReturns($investment);
                $this->payCommission($investment);
                $investment->next_payout_on = $investment->nextMonthlyDate();
            }

            $investment->save();
        });
    }

    /**
     * Create an investment at today's rate, paid from the given account.
     *
     * @throws InsufficientFundsException
     */
    private function create(User $user, int $amount, Account $source, ?Carbon $startedOn = null): Investment
    {
        $startedOn ??= today();
        $settings = PlatformSetting::current();

        $investment = $user->investments()->create([
            'amount' => $amount,
            'principal' => $amount,
            'annual_rate' => $settings->investor_rate,
            'sponsor_rate' => $settings->sponsorRate(),
            'started_on' => $startedOn,
            'locked_until' => $startedOn->copy()->addDays($settings->investment_lock_days),
            'last_accrued_on' => $startedOn,
            'next_payout_on' => $startedOn->copy()->addMonthNoOverflow(),
        ]);

        $this->ledger->transfer($source, Account::pool(), $amount, LedgerTransactionType::Investment, $investment);

        return $investment;
    }

    /**
     * Record an admin's decision on a pending withdrawal.
     *
     * @throws ValidationException
     */
    private function review(InvestmentWithdrawal $withdrawal, User $admin, WithdrawalStatus $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($withdrawal, $admin, $status, $reason): void {
            $withdrawal = InvestmentWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            if ($withdrawal->status !== WithdrawalStatus::Pending) {
                throw ValidationException::withMessages(['review' => 'This withdrawal has already been reviewed.']);
            }

            $withdrawal->status = $status;
            $withdrawal->rejection_reason = $reason;
            $withdrawal->reviewed_by = $admin->id;
            $withdrawal->reviewed_at = now();
            $withdrawal->save();
        });
    }

    /**
     * Pay one locked, approved withdrawal into the investor's wallet.
     *
     * @throws InsufficientFundsException
     */
    private function pay(InvestmentWithdrawal $withdrawal): void
    {
        $investment = Investment::query()->lockForUpdate()->findOrFail($withdrawal->investment_id);

        $this->ledger->transfer(Account::pool(), $investment->user->wallet(), $withdrawal->amount, LedgerTransactionType::InvestmentWithdrawal, $withdrawal);

        $investment->accrueToToday();
        $investment->principal -= $withdrawal->amount;

        if ($investment->principal === 0) {
            $this->payReturns($investment);
            $this->payCommission($investment);
            $investment->closed_at = now();
        }

        $investment->save();

        $withdrawal->status = WithdrawalStatus::Paid;
        $withdrawal->paid_at = now();
        $withdrawal->save();

        if ($withdrawal->usdt_address !== null) {
            $this->walletWithdrawals->request($investment->user, $withdrawal->amount, $withdrawal->usdt_address);
        }
    }

    /**
     * Pay the accrued returns from the platform, keeping any fraction of a cent.
     */
    private function payReturns(Investment $investment): void
    {
        $returns = $investment->accruedCents();

        if ($returns === 0) {
            return;
        }

        $this->ledger->transfer(Account::platform(), $investment->user->wallet(), $returns, LedgerTransactionType::InvestmentReturn, $investment);

        $investment->deductAccruedCents($returns);
        $investment->returns_paid += $returns;
    }

    /**
     * Pay the accrued commission from the platform to the investor's sponsor.
     */
    private function payCommission(Investment $investment): void
    {
        $sponsor = $investment->user->sponsor;
        $commission = $investment->accruedCommissionCents();

        if ($sponsor === null || $commission === 0) {
            return;
        }

        $this->ledger->transfer(Account::platform(), $sponsor->wallet(), $commission, LedgerTransactionType::SponsorCommission, $investment);

        $investment->commission_units -= $commission * Investment::COMMISSION_UNITS_PER_CENT;
        $investment->commission_paid += $commission;
    }
}
