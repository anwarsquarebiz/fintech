<?php

namespace App\Services;

use App\Enums\LedgerTransactionType;
use App\Exceptions\InsufficientFundsException;
use App\Models\Account;
use App\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Ledger
{
    /**
     * Move money between two accounts and record both sides.
     *
     * @param  int  $amount  The amount in cents.
     * @param  Model|null  $source  The record that caused the transfer.
     *
     * @throws InsufficientFundsException
     */
    public function transfer(Account $from, Account $to, int $amount, LedgerTransactionType $type, ?Model $source = null): LedgerTransaction
    {
        if ($amount <= 0 || $from->is($to)) {
            throw new InvalidArgumentException('A transfer needs a positive amount and two different accounts.');
        }

        return DB::transaction(function () use ($from, $to, $amount, $type, $source): LedgerTransaction {
            // Locking in id order stops two opposite transfers from deadlocking.
            $accounts = Account::query()
                ->whereKey([$from->id, $to->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $payer = $accounts[$from->id];

            if (! $payer->type->allowsNegativeBalance() && $payer->balance < $amount) {
                throw new InsufficientFundsException;
            }

            $transaction = new LedgerTransaction(['type' => $type]);
            $transaction->source()->associate($source);
            $transaction->save();

            $this->record($transaction, $payer, -$amount);
            $this->record($transaction, $accounts[$to->id], $amount);

            return $transaction;
        });
    }

    /**
     * Change the balance of a locked account and add the matching entry.
     */
    private function record(LedgerTransaction $transaction, Account $account, int $amount): void
    {
        $account->balance += $amount;
        $account->save();

        $transaction->entries()->create([
            'account_id' => $account->id,
            'amount' => $amount,
            'balance_after' => $account->balance,
        ]);
    }
}
