<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    /**
     * Show loan applications, oldest first, and active loans, overdue first.
     */
    public function index(LoanService $loans): Response
    {
        $activeLoans = Loan::query()->with('user')->where('status', LoanStatus::Active)->oldest('id')->get();
        $activeByBorrower = $activeLoans->groupBy('user_id');

        return Inertia::render('admin/loans', [
            'lendableCash' => $loans->lendableCash(),
            'totalLent' => $activeLoans->sum('principal'),
            'pendingLoans' => Loan::query()
                ->with('user')
                ->where('status', LoanStatus::Pending)
                ->oldest('id')
                ->get()
                ->map(fn (Loan $loan): array => [
                    'id' => $loan->id,
                    'borrower' => $loan->user->name ?? 'Deleted user',
                    'amount' => $loan->amount,
                    'annual_rate' => $loan->annual_rate,
                    'already_owed' => (int) $activeByBorrower->get($loan->user_id)?->sum('principal'),
                    'has_overdue_loan' => (bool) $activeByBorrower->get($loan->user_id)?->contains(fn (Loan $active): bool => $active->isOverdue()),
                ]),
            'activeLoans' => $activeLoans
                ->sortByDesc('interest_due')
                ->values()
                ->map(fn (Loan $loan): array => [
                    'id' => $loan->id,
                    'borrower' => $loan->user->name ?? 'Deleted user',
                    'principal' => $loan->principal,
                    'annual_rate' => $loan->annual_rate,
                    'interest_due' => $loan->interest_due,
                    'interest_paid' => $loan->interest_paid,
                    'next_due_on' => $loan->next_due_on->toDateString(),
                ]),
        ]);
    }

    /**
     * Approve a loan application.
     */
    public function approve(Request $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        $loans->approve($loan, $request->user());

        return to_route('admin.loans.index');
    }

    /**
     * Reject a loan application.
     */
    public function reject(RejectRequest $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        $loans->reject($loan, $request->user(), $request->validated('reason'));

        return to_route('admin.loans.index');
    }
}
