<?php

namespace App\Http\Controllers;

use App\Models\InvestmentPayment;
use App\Services\InvestmentPaymentService;
use App\Services\NowPayments;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class NowPaymentsWebhookController extends Controller
{
    /**
     * Handle a payment notification. The status is read back from NOWPayments,
     * so old or repeated notifications cannot set a wrong one.
     */
    public function __invoke(Request $request, NowPayments $gateway, InvestmentPaymentService $payments): Response
    {
        $payload = json_decode($request->getContent(), true);

        abort_unless(is_array($payload) && $gateway->hasValidSignature($payload, $request->header('x-nowpayments-sig')), 403);

        $payment = InvestmentPayment::query()->firstWhere('gateway_id', (string) ($payload['payment_id'] ?? ''));

        if ($payment === null) {
            // Money sent again to an old address arrives as a new payment that we did not create.
            Log::warning('NOWPayments reported a payment we do not know.', [
                'payment_id' => $payload['payment_id'] ?? null,
                'parent_payment_id' => $payload['parent_payment_id'] ?? null,
            ]);

            return response()->noContent();
        }

        $payments->sync($payment);

        return response()->noContent();
    }
}
