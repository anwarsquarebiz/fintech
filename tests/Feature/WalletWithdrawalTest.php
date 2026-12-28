<?php

use App\Enums\LedgerTransactionType;
use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\WalletWithdrawal;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\WalletWithdrawalService;
use Inertia\Testing\AssertableInertia as Assert;

const USDT_ADDRESS = '0x52908400098527886E0F7030069857D2E4169EE7';

function requestedWithdrawal(): WalletWithdrawal
{
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::platform(), $user->wallet(), 10_000, LedgerTransactionType::InvestmentReturn);

    return app(WalletWithdrawalService::class)->request($user, 6_000, USDT_ADDRESS);
}

test('requesting a withdrawal sets the money aside for the given address', function () {
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::platform(), $user->wallet(), 10_000, LedgerTransactionType::InvestmentReturn);

    $this->actingAs($user)
        ->post('/wallet/withdraw', ['amount' => '60', 'usdt_address' => USDT_ADDRESS])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/wallet');

    expect($user->walletWithdrawals()->sole())
        ->amount->toBe(6_000)
        ->usdt_address->toBe(USDT_ADDRESS)
        ->status->toBe(WithdrawalStatus::Pending);
    expect($user->wallet()->balance)->toBe(4_000);
    expect(Account::withdrawals()->balance)->toBe(6_000);
});

test('withdrawals need a valid bep20 address', function (?string $address) {
    $withdrawal = requestedWithdrawal();
    $investment = app(InvestmentService::class)->open($withdrawal->user, 100_000);
    $this->travelTo($investment->locked_until);

    $this->actingAs($withdrawal->user);
    $this->post('/wallet/withdraw', ['amount' => '10', 'usdt_address' => $address])->assertSessionHasErrors('usdt_address');
    $this->post("/investments/{$investment->id}/withdrawals", ['amount' => '10', 'usdt_address' => $address])->assertSessionHasErrors('usdt_address');

    $this->assertDatabaseCount('wallet_withdrawals', 1);
    $this->assertDatabaseCount('investment_withdrawals', 0);
})->with([
    'missing' => [null],
    'tron' => ['TNDFkiSmBQorNFacb3735q8MnT29sn8BLn'],
    'too short' => ['0x52908400098527886E0F7030069857D2E4169EE'],
    'not hexadecimal' => ['0x52908400098527886E0F7030069857D2E4169EEZ'],
    'zero address' => ['0x0000000000000000000000000000000000000000'],
]);

test('admins record a sent withdrawal once', function () {
    $withdrawal = requestedWithdrawal();
    $hash = '0x'.str_repeat('Ab', 32);
    $this->actingAs(User::factory()->admin()->create());

    $this->post("/admin/wallet-withdrawals/{$withdrawal->id}/sent", ['transaction_hash' => $hash])->assertSessionHasNoErrors();
    $this->post("/admin/wallet-withdrawals/{$withdrawal->id}/reject", ['reason' => 'Too late'])->assertSessionHasErrors('review');

    expect($withdrawal->refresh())->status->toBe(WithdrawalStatus::Paid)->transaction_hash->toBe(strtolower($hash));
    expect(Account::withdrawals()->balance)->toBe(0);
    expect(Account::external()->balance)->toBe(6_000);
    expect((int) LedgerEntry::sum('amount'))->toBe(0);
});

test('one transfer cannot be recorded for two withdrawals', function () {
    $first = requestedWithdrawal();
    $second = requestedWithdrawal();
    $admin = User::factory()->admin()->create();
    $hash = '0x'.str_repeat('ab', 32);
    app(WalletWithdrawalService::class)->markSent($first, $admin, $hash);

    $this->actingAs($admin)
        ->post("/admin/wallet-withdrawals/{$second->id}/sent", ['transaction_hash' => strtoupper($hash)])
        ->assertSessionHasErrors(['transaction_hash' => 'This transfer is already recorded for another withdrawal.']);

    expect($second->refresh()->status)->toBe(WithdrawalStatus::Pending);
});

test('rejecting a withdrawal returns the money', function () {
    $withdrawal = requestedWithdrawal();

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/wallet-withdrawals/{$withdrawal->id}/reject", ['reason' => 'Check the address'])
        ->assertSessionHasNoErrors();

    expect($withdrawal->refresh())->status->toBe(WithdrawalStatus::Rejected)->rejection_reason->toBe('Check the address');
    expect($withdrawal->user->wallet()->balance)->toBe(10_000);
    expect(Account::withdrawals()->balance)->toBe(0);
});

test('only admins can handle withdrawals', function () {
    $withdrawal = requestedWithdrawal();

    $this->actingAs($withdrawal->user)
        ->post("/admin/wallet-withdrawals/{$withdrawal->id}/sent", ['transaction_hash' => '0x'.str_repeat('ab', 32)])
        ->assertForbidden();

    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Pending);
});

test('an approved investment withdrawal joins the transfers to send', function () {
    $user = User::factory()->create();
    $investment = app(InvestmentService::class)->open($user, 100_000);
    $this->travelTo($investment->locked_until);
    $this->actingAs($user)
        ->post("/investments/{$investment->id}/withdrawals", ['amount' => '400', 'usdt_address' => USDT_ADDRESS])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('wallet_withdrawals', 0);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/withdrawals/{$investment->withdrawals()->sole()->id}/approve")
        ->assertSessionHasNoErrors();

    expect($user->wallet()->balance)->toBe(0);
    $this->get('/admin/withdrawals')->assertInertia(fn (Assert $page) => $page
        ->has('openTransfers', 1)
        ->where('openTransfers.0.amount', 40_000)
        ->where('openTransfers.0.usdt_address', USDT_ADDRESS));
});

test('accounts with a withdrawal in progress cannot be deleted', function () {
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::platform(), $user->wallet(), 6_000, LedgerTransactionType::InvestmentReturn);
    app(WalletWithdrawalService::class)->request($user, 6_000, USDT_ADDRESS);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'You have a withdrawal in progress. Wait until it is sent before deleting your account.']);
});
