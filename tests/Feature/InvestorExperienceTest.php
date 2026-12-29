<?php

use App\Enums\LedgerTransactionType;
use App\Models\Account;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;
use Inertia\Testing\AssertableInertia as Assert;

test('the landing page shows the current investor terms', function () {
    PlatformSetting::current()->update(['investor_rate' => 9.5, 'investment_lock_days' => 60]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('investorRate', '9.50')
            ->where('lockDays', 60));
});

test('customers cannot borrow while borrowing is off', function () {
    config(['platform.borrowing_enabled' => false]);
    $this->actingAs(User::factory()->create());

    $this->post('/loans', ['amount' => '100'])->assertNotFound();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('showLoans', false));

    $this->assertDatabaseCount('loans', 0);
});

test('existing borrowers can still see and repay their loan while borrowing is off', function () {
    $investor = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $investor->wallet(), 100_000, LedgerTransactionType::Deposit);
    app(InvestmentService::class)->reinvest($investor, 100_000);
    $borrower = User::factory()->create();
    $loans = app(LoanService::class);
    $loan = $loans->apply($borrower, 50_000);
    $loans->approve($loan, User::factory()->admin()->create());
    config(['platform.borrowing_enabled' => false]);

    $this->actingAs($borrower)
        ->get('/loans')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('showLoans', true)->where('canApply', false));
    $this->post("/loans/{$loan->id}/repayments", ['amount' => '500'])->assertSessionHasNoErrors();

    expect($loan->refresh()->principal)->toBe(0);
});

test('the investor dashboard shows the next payout', function () {
    $this->travelTo('2027-01-01 10:00:00');
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), 10_000_000, LedgerTransactionType::Deposit);
    app(InvestmentService::class)->reinvest($user, 10_000_000);

    $this->travelTo('2027-01-11 10:00:00');

    // Rs 1,00,000 at 10% for the 31 days to 1 February is Rs 849.31.
    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('nextPayout', ['date' => '2027-02-01', 'amount' => 84_931])
            ->has('recentEntries', 2)
            ->where('recentEntries.0.type', 'investment'));
});

test('admins only see loans while borrowing is on', function (bool $isEnabled) {
    config(['platform.borrowing_enabled' => $isEnabled]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('showLoans', $isEnabled));
})->with([true, false]);
