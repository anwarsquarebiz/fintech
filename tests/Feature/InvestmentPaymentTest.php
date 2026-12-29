<?php

use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\InvestmentPayment;
use App\Models\User;
use App\Services\InvestmentService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Http::preventStrayRequests());

function gatewayPayment(array $overrides = []): array
{
    return [
        'payment_id' => 5745459419,
        'payment_status' => 'waiting',
        'pay_address' => '0x52908400098527886E0F7030069857D2E4169EE7',
        'price_amount' => 1000,
        'price_currency' => 'usd',
        'pay_amount' => 1000,
        'pay_currency' => 'usdtbsc',
        ...$overrides,
    ];
}

function startedPayment(User $user): InvestmentPayment
{
    $payment = $user->investmentPayments()->make(['amount' => 100_000, 'status' => PaymentStatus::Waiting, 'pay_currency' => 'usdtbsc']);
    $payment->gateway_id = '5745459419';
    $payment->pay_address = '0x52908400098527886E0F7030069857D2E4169EE7';
    $payment->pay_amount = '1001.25';
    $payment->save();

    return $payment;
}

function notify(array $payload, string $secret = 'test-secret')
{
    ksort($payload);
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);

    return test()->call('POST', '/webhooks/nowpayments', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_NOWPAYMENTS_SIG' => hash_hmac('sha512', $json, $secret),
    ], content: $json);
}

test('investing starts a sandbox payment and invests nothing yet', function () {
    Http::fake(['api-sandbox.nowpayments.io/v1/payment' => Http::response(gatewayPayment(), 201)]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])->assertSessionHasNoErrors();

    $payment = $user->investmentPayments()->sole();
    $response->assertRedirect("/payments/{$payment->id}");
    expect($payment)
        ->amount->toBe(100_000)
        ->status->toBe(PaymentStatus::Waiting)
        ->gateway_id->toBe('5745459419')
        ->pay_amount->toBe('1000');
    $this->assertDatabaseCount('investments', 0);
    Http::assertSent(fn (Request $request) => $request->hasHeader('x-api-key', 'test-key')
        && $request['price_amount'] === 1000
        && $request['price_currency'] === 'usd'
        && $request['pay_currency'] === 'usdtbsc'
        && $request['pay_amount'] === 1000
        && $request['order_id'] === "investment-{$payment->id}"
        && $request['case'] === 'success');
});

test('sponsors can start a payment and see it', function () {
    Http::fake(['*' => Http::response(gatewayPayment(), 201)]);
    $sponsor = User::factory()->sponsor()->create();

    $this->actingAs($sponsor)
        ->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])
        ->assertSessionHasNoErrors();

    $this->get("/payments/{$sponsor->investmentPayments()->sole()->id}")->assertOk();
});

test('the live service is used without a test outcome when the sandbox is off', function () {
    config(['services.nowpayments.sandbox' => false]);
    Http::fake(['api.nowpayments.io/v1/payment' => Http::response(gatewayPayment(), 201)]);

    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => ! isset($request['case']));
});

test('nothing is kept when the payment cannot be started', function () {
    Http::fake(['*' => Http::response(['code' => 'INVALID_API_KEY'], 403)]);

    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])
        ->assertSessionHasErrors(['amount' => 'We could not start this payment. Please try again in a few minutes.']);

    $this->assertDatabaseCount('investment_payments', 0);
});

test('investing is refused while there is no api key', function () {
    config(['services.nowpayments.key' => null]);

    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])
        ->assertSessionHasErrors(['amount' => 'Payments are not set up yet. Please try again later.']);

    $this->assertDatabaseCount('investments', 0);
});

test('a payment that asks for another amount than the investment is dropped', function () {
    Http::fake(['*/payment' => Http::response(gatewayPayment(['pay_amount' => 1003.6]), 201)]);

    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => '1000', 'currency' => 'usdtbsc'])
        ->assertSessionHasErrors('amount');

    $this->assertDatabaseCount('investment_payments', 0);
});

test('coins we do not offer are refused', function () {
    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => '1000', 'currency' => 'btc'])
        ->assertSessionHasErrors('currency');
});

test('a finished payment is invested once', function () {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => 'finished']))]);
    $user = User::factory()->create();
    $payment = startedPayment($user);

    $this->actingAs($user)
        ->get("/payments/{$payment->id}")
        ->assertInertia(fn (Assert $page) => $page->component('payment')->where('payment.status', 'finished')->where('payment.is_open', false));
    notify(['payment_id' => 5745459419, 'payment_status' => 'finished'])->assertNoContent();
    $this->artisan('investments:check-payments')->assertSuccessful();

    $investment = $user->investments()->sole();
    expect($investment)->principal->toBe(100_000)->payment_reference->toBe('5745459419');
    expect($payment->refresh()->investment_id)->toBe($investment->id);
    expect(Account::pool()->balance)->toBe(100_000);
});

test('the scheduled check invests payments whose page was closed', function () {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => 'finished']))]);
    $user = User::factory()->create();
    startedPayment($user);

    $this->artisan('investments:check-payments')->assertSuccessful();

    expect($user->investments()->sole()->principal)->toBe(100_000);
});

test('payments that are not finished are not invested', function (string $status) {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => $status]))]);
    $payment = startedPayment(User::factory()->create());

    notify(['payment_id' => 5745459419, 'payment_status' => $status])->assertNoContent();

    expect($payment->refresh()->status->value)->toBe($status);
    $this->assertDatabaseCount('investments', 0);
})->with(['waiting', 'confirming', 'confirmed', 'sending', 'partially_paid', 'failed', 'refunded', 'expired']);

test('a forged notification is refused', function () {
    startedPayment(User::factory()->create());

    notify(['payment_id' => 5745459419, 'payment_status' => 'finished'], 'wrong-secret')->assertForbidden();
    $this->postJson('/webhooks/nowpayments', ['payment_id' => 5745459419, 'payment_status' => 'finished'])->assertForbidden();

    config(['services.nowpayments.ipn_secret' => null]);
    notify(['payment_id' => 5745459419, 'payment_status' => 'finished'], '')->assertForbidden();

    Http::assertNothingSent();
    $this->assertDatabaseCount('investments', 0);
});

test('signatures match the ones made by javascript', function () {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => 'confirming']))]);
    $payment = startedPayment(User::factory()->create());
    $sorted = '{"fee":{"currency":"btc","depositFee":1e-7},"order_description":"a/b é","pay_amount":15,"payment_id":5745459419}';
    $sent = '{"payment_id":5745459419,"pay_amount":15,"order_description":"a/b é","fee":{"depositFee":1e-7,"currency":"btc"}}';

    $this->call('POST', '/webhooks/nowpayments', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_NOWPAYMENTS_SIG' => hash_hmac('sha512', $sorted, 'test-secret'),
    ], content: $sent)->assertNoContent();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Confirming);
});

test('a payment with another price is not invested', function () {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => 'finished', 'price_amount' => 1]))]);
    startedPayment(User::factory()->create());

    $this->artisan('investments:check-payments')->assertSuccessful();

    $this->assertDatabaseCount('investments', 0);
});

test('a payment an admin already added by hand is not invested again', function () {
    Http::fake(['*/payment/5745459419' => Http::response(gatewayPayment(['payment_status' => 'finished']))]);
    $user = User::factory()->create();
    $payment = startedPayment($user);
    $investment = app(InvestmentService::class)->openByAdmin($user, 100_000, User::factory()->admin()->create(), 'Paid late', '5745459419', today());

    $this->artisan('investments:check-payments')->assertSuccessful();

    $this->assertDatabaseCount('investments', 1);
    expect($payment->refresh()->investment_id)->toBe($investment->id);
});

test('customers cannot see the payment of someone else', function () {
    $payment = startedPayment(User::factory()->create());

    $this->actingAs(User::factory()->create())->get("/payments/{$payment->id}")->assertNotFound();
});

test('accounts with a payment in progress cannot be deleted', function () {
    $user = User::factory()->create();
    startedPayment($user);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'You have a payment in progress. Wait until it is settled before deleting your account.']);
});
