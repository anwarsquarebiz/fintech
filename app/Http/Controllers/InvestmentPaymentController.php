<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\InvestmentPayment;
use App\Services\InvestmentPaymentService;
use App\Services\NowPayments;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvestmentPaymentController extends Controller
{
    /** The page asks again more often than this, but NOWPayments is not. */
    private const SECONDS_BETWEEN_CHECKS = 8;

    /**
     * Show where to send the money and how far the payment is.
     */
    public function show(Request $request, InvestmentPayment $payment, InvestmentPaymentService $payments, NowPayments $gateway): Response
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        if ($payment->isOpen() && ($payment->checked_at === null || $payment->checked_at->diffInSeconds(now()) >= self::SECONDS_BETWEEN_CHECKS)) {
            try {
                $payments->sync($payment);
            } catch (PaymentGatewayException $exception) {
                report($exception);
            }
        }

        return Inertia::render('payment', [
            'isSandbox' => $gateway->isSandbox(),
            'payment' => [
                ...$payment->only(['id', 'amount', 'status', 'gateway_id', 'pay_amount', 'pay_address', 'pay_memo']),
                'coin' => $gateway->currencies()[$payment->pay_currency] ?? strtoupper($payment->pay_currency),
                'is_open' => $payment->isOpen(),
            ],
        ]);
    }
}
