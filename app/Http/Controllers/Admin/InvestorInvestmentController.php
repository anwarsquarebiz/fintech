<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exceptions\InsufficientFundsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvestorInvestmentRequest;
use App\Models\User;
use App\Services\InvestmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class InvestorInvestmentController extends Controller
{
    /**
     * Invest on behalf of a customer.
     */
    public function store(InvestorInvestmentRequest $request, User $investor, InvestmentService $investments): RedirectResponse
    {
        abort_unless($investor->hasRole(UserRole::User), 404);

        try {
            $investments->openByAdmin(
                $investor,
                $request->amountInCents(),
                $request->user(),
                $request->validated('note'),
                $request->validated('payment_reference'),
                $request->receivedOn(),
            );
        } catch (InsufficientFundsException) {
            throw ValidationException::withMessages(['amount' => "This is more than the investor's available balance."]);
        }

        return to_route('admin.investors.show', $investor);
    }
}
