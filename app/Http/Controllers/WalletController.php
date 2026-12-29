<?php

namespace App\Http\Controllers;

use App\Enums\LedgerTransactionType;
use App\Enums\UserRole;
use App\Exceptions\InsufficientFundsException;
use App\Http\Requests\AmountRequest;
use App\Http\Requests\WithdrawalRequest;
use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\WalletWithdrawal;
use App\Services\Ledger;
use App\Services\WalletWithdrawalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    /**
     * Show the user's balance and transaction history.
     */
    public function show(Request $request): Response
    {
        $wallet = $request->user()->wallet();

        return Inertia::render('wallet', [
            'balance' => $wallet->balance,
            'isSponsor' => $request->user()->hasRole(UserRole::Sponsor),
            'canDeposit' => $request->user()->hasActiveLoan(),
            'withdrawals' => $request->user()->walletWithdrawals()
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (WalletWithdrawal $withdrawal): array => $withdrawal->only([
                    'id',
                    'amount',
                    'usdt_address',
                    'status',
                    'transaction_hash',
                    'rejection_reason',
                    'created_at',
                ])),
            'entries' => $wallet->entries()
                ->with('transaction')
                ->latest('id')
                ->paginate(20)
                ->through(fn (LedgerEntry $entry): array => $entry->forWallet()),
        ]);
    }

    /**
     * Add demo money to a borrower's wallet, so that they can repay.
     */
    public function deposit(AmountRequest $request, Ledger $ledger): RedirectResponse
    {
        abort_unless($request->user()->hasActiveLoan(), 403);

        $ledger->transfer(Account::external(), $request->user()->wallet(), $request->amountInCents(), LedgerTransactionType::Deposit);

        return to_route('wallet.show');
    }

    /**
     * Ask for wallet money to be sent to a USDT address.
     */
    public function withdraw(WithdrawalRequest $request, WalletWithdrawalService $withdrawals): RedirectResponse
    {
        try {
            $withdrawals->request($request->user(), $request->amountInCents(), $request->validated('usdt_address'));
        } catch (InsufficientFundsException) {
            throw ValidationException::withMessages(['amount' => 'This is more than your available balance.']);
        }

        return to_route('wallet.show');
    }
}
