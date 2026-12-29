<?php

use App\Enums\LedgerTransactionType;
use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;
use Inertia\Testing\AssertableInertia as Assert;

function userWithBalance(int $cents): User
{
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);

    return $user;
}

function borrowerWithEmptyWallet(): User
{
    app(InvestmentService::class)->open(User::factory()->create(), 100_000);
    $borrower = User::factory()->create();
    $loans = app(LoanService::class);
    $loans->approve($loans->apply($borrower, 50_000), User::factory()->admin()->create());
    app(Ledger::class)->transfer($borrower->wallet(), Account::external(), 50_000, LedgerTransactionType::Withdrawal);

    return $borrower;
}

test('guests are redirected from the wallet to login', function () {
    $this->get('/wallet')->assertRedirect('/login');
});

test('admins do not have a wallet', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/wallet/deposit', ['amount' => '100'])
        ->assertForbidden();

    $this->assertDatabaseCount('ledger_entries', 0);
});

test('users only see their own wallet', function () {
    $user = userWithBalance(5000);
    userWithBalance(9900);

    $this->actingAs($user)
        ->get('/wallet')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wallet')
            ->where('balance', 5000)
            ->has('entries.data', 1)
            ->where('entries.data.0.type', 'deposit')
            ->where('entries.data.0.amount', 5000));
});

test('a deposit is recorded exactly on both sides of the ledger', function () {
    $user = borrowerWithEmptyWallet();

    $this->actingAs($user)
        ->post('/wallet/deposit', ['amount' => '1234.57'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/wallet');

    expect($user->wallet()->balance)->toBe(123457);
    expect(LedgerEntry::latest('id')->limit(2)->pluck('amount')->sort()->values()->all())->toBe([-123457, 123457]);
});

test('users without a loan cannot add money', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/wallet/deposit', ['amount' => '500'])->assertForbidden();
    $this->get('/wallet')->assertInertia(fn (Assert $page) => $page->where('canDeposit', false)->where('isSponsor', false));

    expect($user->wallet()->balance)->toBe(0);
});

test('users can withdraw their full balance', function () {
    $user = userWithBalance(5000);

    $this->actingAs($user)
        ->post('/wallet/withdraw', ['amount' => '50', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/wallet');

    expect($user->wallet()->balance)->toBe(0);
    $this->assertDatabaseHas('ledger_entries', ['account_id' => $user->wallet()->id, 'amount' => -5000, 'balance_after' => 0]);
});

test('users cannot withdraw more than their balance', function () {
    $user = userWithBalance(5000);

    $this->actingAs($user)
        ->post('/wallet/withdraw', ['amount' => '50.01', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertSessionHasErrors(['amount' => 'This is more than your available balance.']);

    expect($user->wallet()->balance)->toBe(5000);
    $this->assertDatabaseCount('ledger_entries', 2);
});

test('invalid amounts are rejected', function (string $amount) {
    $this->actingAs(User::factory()->create())
        ->post('/investments', ['amount' => $amount])
        ->assertSessionHasErrors('amount');

    $this->assertDatabaseCount('ledger_entries', 0);
})->with(['negative' => '-10', 'zero' => '0', 'fraction of a cent' => '10.001', 'above the maximum' => '1000000.01']);

test('users with money in their wallet cannot delete their account', function () {
    $user = userWithBalance(5000);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'Withdraw your available balance before deleting your account.']);

    $this->assertModelExists($user);
});

test('deleting an account keeps its ledger history', function () {
    $user = userWithBalance(5000);
    app(Ledger::class)->transfer($user->wallet(), Account::external(), 5000, LedgerTransactionType::Withdrawal);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($user);
    $this->assertDatabaseCount('ledger_entries', 4);
});
