<?php

use App\Enums\LedgerTransactionType;
use App\Models\Account;
use App\Models\Investment;
use App\Models\LedgerEntry;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2027-01-01 10:00:00'));

function investedBy(User $user, int $cents): Investment
{
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);

    return app(InvestmentService::class)->reinvest($user, $cents);
}

test('sponsors earn commission on the terms of the investment even when nothing is lent', function () {
    $sponsor = User::factory()->sponsor()->create();
    investedBy(User::factory()->for($sponsor, 'sponsor')->create(), 10_000_000);
    PlatformSetting::current()->update(['sponsor_share' => 50]);

    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('investments:process-returns')->assertSuccessful();
    $this->artisan('investments:process-returns')->assertSuccessful();

    // 25% of the 8% spread is 2%. On Rs 1,00,000 for 31 of 365 days that is Rs 169.86.
    expect($sponsor->wallet()->balance)->toBe(16_986);
    expect(Account::platform()->balance)->toBe(-101_917);
    expect((int) LedgerEntry::sum('amount'))->toBe(0);
});

test('closing an investment pays the remaining commission', function () {
    PlatformSetting::current()->update(['investment_lock_days' => 0]);
    $sponsor = User::factory()->sponsor()->create();
    $investment = investedBy(User::factory()->for($sponsor, 'sponsor')->create(), 10_000_000);
    $this->travelTo('2027-01-11 10:00:00');
    $service = app(InvestmentService::class);

    $service->approveWithdrawal($service->requestWithdrawal($investment, 10_000_000), User::factory()->admin()->create());

    // Ten days at 2% on Rs 1,00,000 is Rs 54.79.
    expect($sponsor->wallet()->balance)->toBe(5_479);
});

test('the sponsor of a borrower earns nothing', function () {
    $sponsor = User::factory()->sponsor()->create();
    investedBy(User::factory()->create(), 10_000_000);
    $loans = app(LoanService::class);
    $loans->approve($loans->apply(User::factory()->for($sponsor, 'sponsor')->create(), 5_000_000), User::factory()->admin()->create());

    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    $this->artisan('investments:process-returns')->assertSuccessful();

    expect($sponsor->wallet()->balance)->toBe(0);
    expect(Account::platform()->balance)->toBe(76_438 - 84_931);
});

test('sponsors can withdraw from their wallet but not add money', function () {
    $sponsor = User::factory()->sponsor()->create();
    app(Ledger::class)->transfer(Account::platform(), $sponsor->wallet(), 5_000, LedgerTransactionType::SponsorCommission);

    $this->actingAs($sponsor)->post('/wallet/deposit', ['amount' => '10'])->assertForbidden();
    $this->post('/wallet/withdraw', ['amount' => '20', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])->assertSessionHasNoErrors()->assertRedirect('/wallet');

    expect($sponsor->wallet()->balance)->toBe(3_000);
    $this->get('/wallet')->assertInertia(fn (Assert $page) => $page->where('canDeposit', false));
});

test('the admin dashboard shows what was received and paid each month', function () {
    $sponsor = User::factory()->sponsor()->create();
    investedBy(User::factory()->for($sponsor, 'sponsor')->create(), 10_000_000);
    $loans = app(LoanService::class);
    $admin = User::factory()->admin()->create();
    $loans->approve($loans->apply(User::factory()->create(), 5_000_000), $admin);
    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    $this->artisan('investments:process-returns')->assertSuccessful();

    $this->travelTo('2027-03-02 00:00:00');
    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->has('months', 2)
            ->where('months.0', ['month' => '2027-03-01', 'interest_received' => 0, 'returns_paid' => 0, 'commission_paid' => 0, 'net' => 0])
            ->where('months.1', ['month' => '2027-02-01', 'interest_received' => 76_438, 'returns_paid' => 84_931, 'commission_paid' => 16_986, 'net' => -25_479])
            ->where('position.invested', 10_000_000)
            ->where('position.lent', 5_000_000)
            ->where('position.idle_cash', 5_000_000));
});

test('the sponsor dashboard only counts their own users', function () {
    $sponsor = User::factory()->sponsor()->create();
    investedBy(User::factory()->for($sponsor, 'sponsor')->create(), 10_000_000);
    investedBy(User::factory()->for(User::factory()->sponsor(), 'sponsor')->create(), 3_000_000);

    $this->travelTo('2027-01-11 10:00:00');
    $this->actingAs($sponsor)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sponsor/dashboard')
            ->where('userCount', 1)
            ->where('invested', 10_000_000)
            ->where('commissionBuilding', 5_479));
});

test('a sponsor earns returns but no commission on their own investment', function () {
    $sponsor = User::factory()->sponsor()->create();
    investedBy($sponsor, 10_000_000);

    $this->travelTo('2027-01-11 10:00:00');
    $this->actingAs($sponsor)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('ownInvested', 10_000_000)
            ->where('ownReturnsBuilding', 27_397)
            ->where('invested', 0)
            ->where('commissionBuilding', 0));
    $this->get('/investments')->assertOk()->assertInertia(fn (Assert $page) => $page->has('investments', 1));

    $this->travelTo('2027-02-01 00:10:00');
    $this->artisan('investments:process-returns')->assertSuccessful();

    expect($sponsor->wallet()->entries()->with('transaction')->get()->pluck('transaction.type')->all())
        ->toContain(LedgerTransactionType::InvestmentReturn)
        ->not->toContain(LedgerTransactionType::SponsorCommission);
});
