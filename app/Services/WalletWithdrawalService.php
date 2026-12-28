<?php

namespace App\Services;

use App\Enums\LedgerTransactionType;
use App\Enums\WithdrawalStatus;
use App\Exceptions\InsufficientFundsException;
use App\Models\Account;
use App\Models\User;
use App\Models\WalletWithdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sends wallet money to USDT (BEP20) addresses. An admin makes the transfer by hand.
 * All amounts are in cents.
 */
class WalletWithdrawalService
{
    public function __construct(private Ledger $ledger) {}

    /**
     * Ask for a withdrawal. The money is set aside until an admin sends it.
     *
     * @throws InsufficientFundsException
     */
    public function request(User $user, int $amount, string $usdtAddress): WalletWithdrawal
    {
        return DB::transaction(function () use ($user, $amount, $usdtAddress): WalletWithdrawal {
            $withdrawal = $user->walletWithdrawals()->create([
                'amount' => $amount,
                'usdt_address' => $usdtAddress,
                'status' => WithdrawalStatus::Pending,
            ]);

            $this->ledger->transfer($user->wallet(), Account::withdrawals(), $amount, LedgerTransactionType::Withdrawal, $withdrawal);

            return $withdrawal;
        });
    }

    /**
     * Record that an admin has sent the money.
     *
     * @throws ValidationException
     */
    public function markSent(WalletWithdrawal $withdrawal, User $admin, string $transactionHash): void
    {
        DB::transaction(function () use ($withdrawal, $admin, $transactionHash): void {
            $withdrawal = $this->review($withdrawal, $admin, WithdrawalStatus::Paid);
            $withdrawal->transaction_hash = $transactionHash;
            $withdrawal->save();

            $this->ledger->transfer(Account::withdrawals(), Account::external(), $withdrawal->amount, LedgerTransactionType::WithdrawalSent, $withdrawal);
        });
    }

    /**
     * Reject a withdrawal and return the money to the wallet.
     *
     * @throws ValidationException
     */
    public function reject(WalletWithdrawal $withdrawal, User $admin, string $reason): void
    {
        DB::transaction(function () use ($withdrawal, $admin, $reason): void {
            $withdrawal = $this->review($withdrawal, $admin, WithdrawalStatus::Rejected);
            $withdrawal->rejection_reason = $reason;
            $withdrawal->save();

            $this->ledger->transfer(Account::withdrawals(), $withdrawal->user->wallet(), $withdrawal->amount, LedgerTransactionType::WithdrawalReturned, $withdrawal);
        });
    }

    /**
     * Lock a pending withdrawal and set the decision. Does not save.
     *
     * @throws ValidationException
     */
    private function review(WalletWithdrawal $withdrawal, User $admin, WithdrawalStatus $status): WalletWithdrawal
    {
        $withdrawal = WalletWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

        if ($withdrawal->status !== WithdrawalStatus::Pending) {
            throw ValidationException::withMessages(['review' => 'This withdrawal has already been handled.']);
        }

        $withdrawal->status = $status;
        $withdrawal->reviewed_by = $admin->id;
        $withdrawal->reviewed_at = now();

        return $withdrawal;
    }
}
