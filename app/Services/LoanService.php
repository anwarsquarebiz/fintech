<?php

namespace App\Services;

use App\Enums\LedgerTransactionType;
use App\Enums\LoanStatus;
use App\Enums\WithdrawalStatus;
use App\Exceptions\InsufficientFundsException;
use App\Models\Account;
use App\Models\InvestmentWithdrawal;
use App\Models\Loan;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All amounts are in cents.
 */
class LoanService
{
    public function __construct(private Ledger $ledger, private InvestmentService $investments) {}

    /**
     * Get how much more the user may apply for.
     */
    public function remainingLimit(User $user): int
    {
        $openLoans = $user->loans()->whereIn('status', LoanStatus::open())->get();
        $borrowed = $openLoans->sum(fn (Loan $loan): int => $loan->status === LoanStatus::Pending ? $loan->amount : $loan->principal);

        return max(0, PlatformSetting::current()->borrowing_limit - $borrowed);
    }

    /**
     * Get the pool cash that is not promised to approved withdrawals.
     */
    public function lendableCash(): int
    {
        $promised = (int) InvestmentWithdrawal::query()->where('status', WithdrawalStatus::Approved)->sum('amount');

        return max(0, Account::pool()->balance - $promised);
    }

    /**
     * Apply for a loan at today's rate.
     *
     * @throws ValidationException
     */
    public function apply(User $user, int $amount): Loan
    {
        return DB::transaction(function () use ($user, $amount): Loan {
            // Locking the user stops two applications from both using the same limit.
            User::query()->lockForUpdate()->findOrFail($user->id);

            if ($amount > $this->remainingLimit($user)) {
                throw ValidationException::withMessages(['amount' => 'This is more than your remaining borrowing limit.']);
            }

            return $user->loans()->create([
                'amount' => $amount,
                'annual_rate' => PlatformSetting::current()->borrower_rate,
                'status' => LoanStatus::Pending,
            ]);
        });
    }

    /**
     * Approve a loan and pay it into the borrower's wallet.
     *
     * @throws ValidationException
     */
    public function approve(Loan $loan, User $admin): void
    {
        DB::transaction(function () use ($loan, $admin): void {
            $loan = $this->lockPending($loan);

            if ($loan->amount > $this->lendableCash()) {
                throw $this->poolShortage();
            }

            try {
                $this->ledger->transfer(Account::pool(), $loan->user->wallet(), $loan->amount, LedgerTransactionType::LoanDisbursement, $loan);
            } catch (InsufficientFundsException) {
                throw $this->poolShortage();
            }

            $loan->status = LoanStatus::Active;
            $loan->principal = $loan->amount;
            $loan->reviewed_by = $admin->id;
            $loan->reviewed_at = now();
            $loan->started_on = today();
            $loan->last_accrued_on = today();
            $loan->next_due_on = $loan->nextMonthlyDate();
            $loan->save();
        });
    }

    /**
     * Reject a loan application.
     *
     * @throws ValidationException
     */
    public function reject(Loan $loan, User $admin, string $reason): void
    {
        DB::transaction(function () use ($loan, $admin, $reason): void {
            $loan = $this->lockPending($loan);

            $loan->status = LoanStatus::Rejected;
            $loan->rejection_reason = $reason;
            $loan->reviewed_by = $admin->id;
            $loan->reviewed_at = now();
            $loan->save();
        });
    }

    /**
     * Repay from the borrower's wallet: overdue interest first, then principal,
     * then the interest that has built up since the last due date.
     *
     * @throws InsufficientFundsException
     * @throws ValidationException
     */
    public function repay(Loan $loan, int $amount): void
    {
        DB::transaction(function () use ($loan, $amount): void {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($loan->status !== LoanStatus::Active) {
                throw ValidationException::withMessages(['amount' => 'This loan has nothing to repay.']);
            }

            $loan->accrueToToday();

            if ($amount > $loan->payoffAmount()) {
                throw ValidationException::withMessages(['amount' => 'This is more than you owe on this loan.']);
            }

            $overdueInterest = min($amount, $loan->interest_due);
            $principal = min($amount - $overdueInterest, $loan->principal);
            $accruedInterest = $amount - $overdueInterest - $principal;

            $this->payInterest($loan, $overdueInterest + $accruedInterest);

            if ($principal > 0) {
                $this->ledger->transfer($loan->user->wallet(), Account::pool(), $principal, LedgerTransactionType::LoanRepayment, $loan);
            }

            $loan->interest_due -= $overdueInterest;
            $loan->principal -= $principal;
            $loan->deductAccruedCents($accruedInterest);

            $this->closeIfRepaid($loan);
            $loan->save();
        });

        $this->investments->payApprovedWithdrawals();
    }

    /**
     * Add the interest up to today, bill it if a month is complete, and collect
     * what is due from the wallet. Running this more than once a day is safe.
     */
    public function processInterest(Loan $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($loan->status !== LoanStatus::Active) {
                return;
            }

            $loan->accrueToToday();

            if (today()->gte($loan->next_due_on)) {
                $interest = $loan->accruedCents();
                $loan->deductAccruedCents($interest);
                $loan->interest_due += $interest;
                $loan->next_due_on = $loan->nextMonthlyDate();
            }

            $this->collectInterestDue($loan);
            $this->closeIfRepaid($loan);
            $loan->save();
        });
    }

    /**
     * Take as much of the due interest as the wallet holds. The rest stays owed.
     */
    private function collectInterestDue(Loan $loan): void
    {
        $collectable = min($loan->interest_due, $loan->user->wallet()->balance);

        try {
            $this->payInterest($loan, $collectable);
        } catch (InsufficientFundsException) {
            // The wallet was spent at this moment. The next run tries again.
            return;
        }

        $loan->interest_due -= $collectable;
    }

    /**
     * Move interest from the borrower's wallet to the platform.
     *
     * @throws InsufficientFundsException
     */
    private function payInterest(Loan $loan, int $amount): void
    {
        if ($amount === 0) {
            return;
        }

        $this->ledger->transfer($loan->user->wallet(), Account::platform(), $amount, LedgerTransactionType::LoanInterest, $loan);

        $loan->interest_paid += $amount;
    }

    /**
     * Close the loan once nothing is owed.
     */
    private function closeIfRepaid(Loan $loan): void
    {
        if ($loan->payoffAmount() === 0) {
            $loan->status = LoanStatus::Repaid;
            $loan->closed_at = now();
        }
    }

    /**
     * Lock a loan that is still waiting for review.
     *
     * @throws ValidationException
     */
    private function lockPending(Loan $loan): Loan
    {
        $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

        if ($loan->status !== LoanStatus::Pending) {
            throw ValidationException::withMessages(['review' => 'This loan has already been reviewed.']);
        }

        return $loan;
    }

    private function poolShortage(): ValidationException
    {
        return ValidationException::withMessages(['review' => 'The pool does not have enough free cash for this loan.']);
    }
}
