<?php

use App\Enums\LedgerTransactionType;
use App\Models\Account;
use App\Models\Investment;
use App\Models\LedgerEntry;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2027-01-01 10:00:00'));

function investor(int $cents): User
{
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);

    return $user;
}

test('admins cannot invest', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/investments', ['amount' => '100'])
        ->assertForbidden();

    $this->assertDatabaseCount('investments', 0);
});

test('investing goes straight to the pool on the current terms', function () {
    $user = User::factory()->create();

    app(InvestmentService::class)->open($user, 400_000);

    $investment = $user->investments()->sole();
    expect($investment->principal)->toBe(400_000);
    expect($investment->annual_rate)->toBe('10.00');
    expect($investment->locked_until->toDateString())->toBe('2027-04-01');
    expect($user->wallet()->balance)->toBe(0);
    $this->assertDatabaseMissing('ledger_entries', ['account_id' => $user->wallet()->id]);
    expect(Account::external()->balance)->toBe(-400_000);
    expect(Account::pool()->balance)->toBe(400_000);
});

test('investments below the minimum are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/investments', ['amount' => '249.99', 'currency' => 'usdtbsc'])
        ->assertSessionHasErrors(['amount' => 'The minimum investment is $250.']);

    $this->assertDatabaseCount('investment_payments', 0);
});

test('the minimum investment set by an admin applies everywhere', function () {
    PlatformSetting::current()->update(['minimum_investment' => 100_000]);
    $user = User::factory()->create();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('minimumInvestment', 1000));
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('minimumInvestment', 1000));
    $this->get('/investments')->assertInertia(fn (Assert $page) => $page->where('minimumInvestment', 1000));

    $this->post('/investments', ['amount' => '999.99', 'currency' => 'usdtbsc'])
        ->assertSessionHasErrors(['amount' => 'The minimum investment is $1,000.']);
});

test('payouts can be reinvested in any amount', function () {
    $user = investor(5000);

    $this->actingAs($user)
        ->post('/investments/reinvest', ['amount' => '20'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/investments');

    expect($user->investments()->sole()->principal)->toBe(2000);
    expect($user->wallet()->balance)->toBe(3000);
});

test('users cannot reinvest more than their available balance', function () {
    $user = investor(5000);

    $this->actingAs($user)
        ->post('/investments/reinvest', ['amount' => '50.01'])
        ->assertSessionHasErrors(['amount' => 'This is more than your available balance.']);

    $this->assertDatabaseCount('investments', 0);
    expect($user->wallet()->balance)->toBe(5000);
});

test('returns are paid once a month from the platform account', function () {
    $user = investor(10_000_000);
    app(InvestmentService::class)->reinvest($user, 10_000_000);

    $this->travelTo('2027-01-31 00:10:00');
    $this->artisan('investments:process-returns')->assertSuccessful();
    expect($user->wallet()->balance)->toBe(0);
    expect(Investment::sole()->accruedCents())->toBe(82_191);

    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('investments:process-returns')->assertSuccessful();
    $this->artisan('investments:process-returns')->assertSuccessful();

    // Rs 1,00,000 at 10% for 31 of 365 days is Rs 849.31.
    expect($user->wallet()->balance)->toBe(84_931);
    expect(Account::platform()->balance)->toBe(-84_931);
    expect(Account::pool()->balance)->toBe(10_000_000);
    expect(Investment::sole()->next_payout_on->toDateString())->toBe('2027-03-01');
    expect((int) LedgerEntry::sum('amount'))->toBe(0);
});

test('changing the settings does not change existing investments', function () {
    $user = investor(10_000_000);
    app(InvestmentService::class)->reinvest($user, 10_000_000);
    PlatformSetting::current()->update(['investor_rate' => 5, 'investment_lock_days' => 30]);

    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('investments:process-returns')->assertSuccessful();

    expect($user->wallet()->balance)->toBe(84_931);
    expect(Investment::sole()->locked_until->toDateString())->toBe('2027-04-01');
});

test('users with an active investment cannot delete their account', function () {
    $user = investor(5000);
    app(InvestmentService::class)->reinvest($user, 5000);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'Withdraw your investments before deleting your account.']);

    $this->assertModelExists($user);
});
