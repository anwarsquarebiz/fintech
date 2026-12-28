<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFundsException;
use App\Http\Requests\AmountRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class LoanRepaymentController extends Controller
{
    /**
     * Repay part or all of one of the user's loans.
     */
    public function store(AmountRequest $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        abort_unless($loan->user_id === $request->user()->id, 404);

        try {
            $loans->repay($loan, $request->amountInCents());
        } catch (InsufficientFundsException) {
            throw ValidationException::withMessages(['amount' => 'This is more than your available balance.']);
        }

        return to_route('loans.index');
    }
}
