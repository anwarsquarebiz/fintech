<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectRequest;
use App\Models\Account;
use App\Models\InvestmentWithdrawal;
use App\Models\WalletWithdrawal;
use App\Services\InvestmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WithdrawalController extends Controller
{
    /**
     * Show open withdrawal requests, oldest first, and recent decisions.
     */
    public function index(): Response
    {
        $withdrawals = InvestmentWithdrawal::query()->with('investment.user');
        $transfers = WalletWithdrawal::query()->with('user');

        return Inertia::render('admin/withdrawals', [
            'poolBalance' => Account::pool()->balance,
            'openTransfers' => $transfers->clone()
                ->whereIn('status', WithdrawalStatus::open())
                ->oldest('id')
                ->get()
                ->map($this->presentTransfer(...)),
            'recentTransfers' => $transfers->clone()
                ->whereNotIn('status', WithdrawalStatus::open())
                ->latest('reviewed_at')
                ->limit(20)
                ->get()
                ->map($this->presentTransfer(...)),
            'openWithdrawals' => $withdrawals->clone()
                ->whereIn('status', WithdrawalStatus::open())
                ->oldest('id')
                ->get()
                ->map($this->present(...)),
            'recentWithdrawals' => $withdrawals->clone()
                ->whereNotIn('status', WithdrawalStatus::open())
                ->latest('reviewed_at')
                ->limit(20)
                ->get()
                ->map($this->present(...)),
        ]);
    }

    /**
     * Approve a withdrawal request.
     */
    public function approve(Request $request, InvestmentWithdrawal $withdrawal, InvestmentService $investments): RedirectResponse
    {
        $investments->approveWithdrawal($withdrawal, $request->user());

        return to_route('admin.withdrawals.index');
    }

    /**
     * Reject a withdrawal request.
     */
    public function reject(RejectRequest $request, InvestmentWithdrawal $withdrawal, InvestmentService $investments): RedirectResponse
    {
        $investments->rejectWithdrawal($withdrawal, $request->user(), $request->validated('reason'));

        return to_route('admin.withdrawals.index');
    }

    /**
     * Get the details of a transfer to a USDT address.
     *
     * @return array{id: int, recipient: string, amount: int, usdt_address: string, status: WithdrawalStatus, transaction_hash: string|null, rejection_reason: string|null, created_at: mixed}
     */
    private function presentTransfer(WalletWithdrawal $withdrawal): array
    {
        return [
            'id' => $withdrawal->id,
            'recipient' => $withdrawal->user->name ?? 'Deleted user',
            'amount' => $withdrawal->amount,
            'usdt_address' => $withdrawal->usdt_address,
            'status' => $withdrawal->status,
            'transaction_hash' => $withdrawal->transaction_hash,
            'rejection_reason' => $withdrawal->rejection_reason,
            'created_at' => $withdrawal->created_at,
        ];
    }

    /**
     * Get the withdrawal details shown to the admin.
     *
     * @return array{id: int, investor: string, amount: int, usdt_address: string|null, status: WithdrawalStatus, rejection_reason: string|null, created_at: mixed}
     */
    private function present(InvestmentWithdrawal $withdrawal): array
    {
        return [
            'id' => $withdrawal->id,
            'investor' => $withdrawal->investment->user->name ?? 'Deleted user',
            'amount' => $withdrawal->amount,
            'usdt_address' => $withdrawal->usdt_address,
            'status' => $withdrawal->status,
            'rejection_reason' => $withdrawal->rejection_reason,
            'created_at' => $withdrawal->created_at,
        ];
    }
}
