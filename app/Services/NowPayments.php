<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Client for the NOWPayments API.
 */
class NowPayments
{
    private const LIVE_URL = 'https://api.nowpayments.io/v1';

    private const SANDBOX_URL = 'https://api-sandbox.nowpayments.io/v1';

    public function isConfigured(): bool
    {
        return filled(config('services.nowpayments.key'));
    }

    public function isSandbox(): bool
    {
        return (bool) config('services.nowpayments.sandbox');
    }

    /**
     * Get the coins customers can pay with, by NOWPayments code.
     *
     * @return array<string, string>
     */
    public function currencies(): array
    {
        return config('services.nowpayments.currencies');
    }

    /**
     * Create a payment priced in dollars. The amount is in cents. One dollar is always
     * one USDT. For other coins, NOWPayments converts the price at its current rate.
     *
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    public function createPayment(int $amount, string $payCurrency, string $orderId): array
    {
        $payload = [
            'price_amount' => $amount / 100,
            'price_currency' => 'usd',
            'pay_currency' => $payCurrency,
            'order_id' => $orderId,
            'order_description' => 'Investment',
        ];

        if ($this->isDollarCoin($payCurrency)) {
            $payload['pay_amount'] = $amount / 100;
        }

        if (! Str::contains(route('webhooks.nowpayments'), ['//localhost', '//127.0.0.1'])) {
            $payload['ipn_callback_url'] = route('webhooks.nowpayments');
        }

        if ($this->isSandbox()) {
            $payload['case'] = config('services.nowpayments.sandbox_case');
        }

        return $this->send(fn (PendingRequest $request): Response => $request->post('payment', $payload));
    }

    /**
     * Determine if one unit of the coin counts as one dollar.
     */
    public function isDollarCoin(string $currency): bool
    {
        return str_starts_with($currency, 'usdt');
    }

    /**
     * Get the current state of a payment.
     *
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    public function payment(string $id): array
    {
        return $this->send(fn (PendingRequest $request): Response => $request->get('payment/'.rawurlencode($id)));
    }

    /**
     * Determine if a notification was signed with our IPN secret.
     *
     * @param  array<string, mixed>  $payload
     */
    public function hasValidSignature(array $payload, ?string $signature): bool
    {
        $secret = trim((string) config('services.nowpayments.ipn_secret'));

        if ($secret === '' || $signature === null) {
            return false;
        }

        $json = json_encode($this->sortKeys($payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // JavaScript writes 1e-7 where PHP writes 1.0e-7, and the signature covers the JavaScript form.
        $json = preg_replace('/(?<=\d)\.0(?=e[+-]?\d)/', '', $json);

        return hash_equals(hash_hmac('sha512', $json, $secret), strtolower($signature));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    private function send(callable $call): array
    {
        try {
            $response = $call(
                Http::baseUrl($this->isSandbox() ? self::SANDBOX_URL : self::LIVE_URL)
                    ->withHeaders(['x-api-key' => trim((string) config('services.nowpayments.key'))])
                    ->withOptions($this->certificateOptions())
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
            );
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('NOWPayments could not be reached.', previous: $exception);
        }

        if ($response->failed() || ! is_array($response->json())) {
            Log::warning('NOWPayments rejected a request.', [
                'status' => $response->status(),
                'code' => $response->json('code'),
                'message' => $response->json('message'),
            ]);

            throw new PaymentGatewayException("NOWPayments answered with status {$response->status()}.");
        }

        return $response->json();
    }

    /**
     * PHP for Windows comes without certificate authorities, so use the ones Windows trusts.
     *
     * @return array<string, mixed>
     */
    private function certificateOptions(): array
    {
        return PHP_OS_FAMILY === 'Windows' ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]] : [];
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function sortKeys(array $values): array
    {
        ksort($values);

        return array_map(fn (mixed $value): mixed => is_array($value) ? $this->sortKeys($value) : $value, $values);
    }
}
