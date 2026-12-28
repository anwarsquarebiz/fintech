<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectRequest;
use App\Http\Requests\Admin\WithdrawalSentRequest;
use App\Models\WalletWithdrawal;
use App\Services\WalletWithdrawalService;
use Illuminate\Http\RedirectResponse;

class WalletWithdrawalController extends Controller
{
    /**
     * Record that the money was sent.
     */
    public function sent(WithdrawalSentRequest $request, WalletWithdrawal $withdrawal, WalletWithdrawalService $withdrawals): RedirectResponse
    {
        $withdrawals->markSent($withdrawal, $request->user(), $request->validated('transaction_hash'));

        return to_route('admin.withdrawals.index');
    }

    /**
     * Reject the withdrawal and return the money.
     */
    public function reject(RejectRequest $request, WalletWithdrawal $withdrawal, WalletWithdrawalService $withdrawals): RedirectResponse
    {
        $withdrawals->reject($withdrawal, $request->user(), $request->validated('reason'));

        return to_route('admin.withdrawals.index');
    }
}
