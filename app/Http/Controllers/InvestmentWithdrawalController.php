<?php

namespace App\Http\Controllers;

use App\Http\Requests\WithdrawalRequest;
use App\Models\Investment;
use App\Services\InvestmentService;
use Illuminate\Http\RedirectResponse;

class InvestmentWithdrawalController extends Controller
{
    /**
     * Request a withdrawal from one of the user's investments.
     */
    public function store(WithdrawalRequest $request, Investment $investment, InvestmentService $investments): RedirectResponse
    {
        abort_unless($investment->user_id === $request->user()->id, 404);

        $investments->requestWithdrawal($investment, $request->amountInCents(), $request->validated('usdt_address'));

        return to_route('investments.index');
    }
}
