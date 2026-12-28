<?php

namespace App\Http\Controllers;

use App\Http\Requests\AmountRequest;
use App\Models\Loan;
use App\Models\PlatformSetting;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    /**
     * Show the user's loans and today's terms.
     */
    public function index(Request $request, LoanService $loans): Response
    {
        return Inertia::render('loans', [
            'walletBalance' => $request->user()->wallet()->balance,
            'borrowerRate' => PlatformSetting::current()->borrower_rate,
            'canApply' => config('platform.borrowing_enabled'),
            'remainingLimit' => $loans->remainingLimit($request->user()),
            'loans' => $request->user()->loans()
                ->latest('id')
                ->get()
                ->map(fn (Loan $loan): array => [
                    'id' => $loan->id,
                    'amount' => $loan->amount,
                    'principal' => $loan->principal,
                    'annual_rate' => $loan->annual_rate,
                    'status' => $loan->status,
                    'rejection_reason' => $loan->rejection_reason,
                    'started_on' => $loan->started_on?->toDateString(),
                    'next_due_on' => $loan->next_due_on?->toDateString(),
                    'accrued_interest' => $loan->accruedCents(),
                    'interest_due' => $loan->interest_due,
                    'interest_paid' => $loan->interest_paid,
                    'payoff_amount' => $loan->payoffAmount(),
                ]),
        ]);
    }

    /**
     * Apply for a loan.
     */
    public function store(AmountRequest $request, LoanService $loans): RedirectResponse
    {
        $loans->apply($request->user(), $request->amountInCents());

        return to_route('loans.index');
    }
}
