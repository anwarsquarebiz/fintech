<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Investment;
use App\Models\InvestmentPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Takes payments for new investments. All amounts are in cents.
 */
class InvestmentPaymentService
{
    public function __construct(private NowPayments $gateway, private InvestmentService $investments) {}

    /**
     * Get what the invest form needs to know about paying.
     *
     * @return array{currencies: array<string, string>, isSandbox: bool}
     */
    public function options(): array
    {
        return [
            'currencies' => $this->gateway->currencies(),
            'isSandbox' => $this->gateway->isSandbox(),
        ];
    }

    /**
     * Start a payment. The investment is made once the money has arrived.
     *
     * @throws PaymentGatewayException
     */
    public function start(User $user, int $amount, string $payCurrency): InvestmentPayment
    {
        $payment = $user->investmentPayments()->create([
            'amount' => $amount,
            'status' => PaymentStatus::Waiting,
            'pay_currency' => $payCurrency,
        ]);

        try {
            $details = $this->gateway->createPayment($amount, $payCurrency, "investment-{$payment->id}");

            if (blank($details['payment_id'] ?? null) || blank($details['pay_address'] ?? null) || ! is_numeric($details['pay_amount'] ?? null)) {
                throw new PaymentGatewayException('NOWPayments did not return the payment details.');
            }

            if ($this->gateway->isDollarCoin($payCurrency) && abs((float) $details['pay_amount'] - $amount / 100) >= 0.000001) {
                throw new PaymentGatewayException('NOWPayments asked for a different amount than the investment.');
            }
        } catch (PaymentGatewayException $exception) {
            $payment->delete();

            throw $exception;
        }

        $payment->gateway_id = (string) $details['payment_id'];
        $payment->pay_address = $details['pay_address'];
        $payment->pay_amount = $this->coinAmount($details['pay_amount']);
        $payment->pay_memo = $details['payin_extra_id'] ?? null;
        $payment->checked_at = now();
        $payment->save();

        return $payment;
    }

    /**
     * Ask NOWPayments for the latest status, and invest the money if it has arrived.
     * Running this more than once never invests twice.
     *
     * @throws PaymentGatewayException
     */
    public function sync(InvestmentPayment $payment): void
    {
        if ($payment->gateway_id === null) {
            return;
        }

        $details = $this->gateway->payment($payment->gateway_id);
        $status = PaymentStatus::tryFrom((string) ($details['payment_status'] ?? ''));

        if ($status === null) {
            throw new PaymentGatewayException('NOWPayments returned an unknown payment status.');
        }

        if ((int) round((float) ($details['price_amount'] ?? 0) * 100) !== $payment->amount || strtolower((string) ($details['price_currency'] ?? '')) !== 'usd') {
            throw new PaymentGatewayException("The price of payment {$payment->gateway_id} does not match our record.");
        }

        DB::transaction(function () use ($payment, $status): void {
            $locked = InvestmentPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $locked->checked_at = now();

            if ($locked->investment_id === null) {
                $locked->status = $status;

                if ($status === PaymentStatus::Finished && $locked->user !== null) {
                    $locked->investment_id = $this->invest($locked)->id;
                }
            } elseif ($status !== PaymentStatus::Finished) {
                Log::warning('A payment changed after it was invested.', ['payment' => $locked->id, 'status' => $status->value]);
            }

            $locked->save();
        });

        $payment->refresh();
    }

    /**
     * Make the investment, unless an admin already added it by hand with this payment as reference.
     */
    private function invest(InvestmentPayment $payment): Investment
    {
        return Investment::query()->firstWhere('payment_reference', $payment->gateway_id)
            ?? $this->investments->open($payment->user, $payment->amount, $payment->gateway_id);
    }

    /**
     * Write a coin amount in full, without an exponent.
     */
    private function coinAmount(int|float|string $amount): string
    {
        $text = is_string($amount) ? $amount : json_encode($amount);

        return stripos($text, 'e') === false ? $text : rtrim(rtrim(number_format((float) $text, 18, '.', ''), '0'), '.');
    }
}
