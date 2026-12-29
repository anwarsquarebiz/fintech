<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentGatewayException;
use App\Http\Requests\AmountRequest;
use App\Http\Requests\InvestmentRequest;
use App\Models\Investment;
use App\Models\InvestmentPayment;
use App\Models\InvestmentWithdrawal;
use App\Models\PlatformSetting;
use App\Services\InvestmentPaymentService;
use App\Services\InvestmentService;
use App\Services\NowPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvestmentController extends Controller
{
    /**
     * Show the user's investments and today's terms.
     */
    public function index(Request $request, InvestmentPaymentService $payments): Response
    {
        $settings = PlatformSetting::current();

        return Inertia::render('investments', [
            'minimumInvestment' => $settings->minimumInvestmentDollars(),
            'investorRate' => $settings->investor_rate,
            'lockDays' => $settings->investment_lock_days,
            'paymentOptions' => $payments->options(),
            'payments' => $request->user()->investmentPayments()
                ->whereIn('status', [...PaymentStatus::open(), PaymentStatus::PartiallyPaid])
                ->whereNull('investment_id')
                ->latest('id')
                ->get()
                ->map(fn (InvestmentPayment $payment): array => $payment->only(['id', 'amount', 'status'])),
            'investments' => $request->user()->investments()
                ->with(['withdrawals' => fn ($query) => $query->latest('id')])
                ->latest('id')
                ->get()
                ->map(fn (Investment $investment): array => [
                    'id' => $investment->id,
                    'amount' => $investment->amount,
                    'principal' => $investment->principal,
                    'annual_rate' => $investment->annual_rate,
                    'started_on' => $investment->started_on->toDateString(),
                    'locked_until' => $investment->locked_until->toDateString(),
                    'next_payout_on' => $investment->next_payout_on->toDateString(),
                    'is_locked' => $investment->isLocked(),
                    'is_closed' => $investment->closed_at !== null,
                    'accrued_returns' => $investment->accruedCents(),
                    'returns_paid' => $investment->returns_paid,
                    'added_by_team' => $investment->recorded_by !== null || $investment->admin_note !== null,
                    'payment_reference' => $investment->payment_reference,
                    'withdrawable' => $investment->withdrawablePrincipal(),
                    'withdrawals' => $investment->withdrawals->map(fn (InvestmentWithdrawal $withdrawal): array => $withdrawal->only([
                        'id',
                        'amount',
                        'usdt_address',
                        'status',
                        'rejection_reason',
                        'created_at',
                    ])),
                ]),
        ]);
    }

    /**
     * Start the payment for a new investment.
     */
    public function store(InvestmentRequest $request, InvestmentPaymentService $payments, NowPayments $gateway): RedirectResponse
    {
        if (! $gateway->isConfigured()) {
            throw ValidationException::withMessages(['amount' => 'Payments are not set up yet. Please try again later.']);
        }

        try {
            $payment = $payments->start($request->user(), $request->amountInCents(), $request->validated('currency'));
        } catch (PaymentGatewayException $exception) {
            report($exception);

            throw ValidationException::withMessages(['amount' => 'We could not start this payment. Please try again in a few minutes.']);
        }

        return to_route('payments.show', $payment);
    }

    /**
     * Invest money the user has received in payouts.
     */
    public function reinvest(AmountRequest $request, InvestmentService $investments): RedirectResponse
    {
        try {
            $investments->reinvest($request->user(), $request->amountInCents());
        } catch (InsufficientFundsException) {
            throw ValidationException::withMessages(['amount' => 'This is more than your available balance.']);
        }

        return to_route('investments.index');
    }
}
