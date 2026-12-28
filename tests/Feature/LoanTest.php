<?php

use App\Enums\LedgerTransactionType;
use App\Enums\LoanStatus;
use App\Models\Account;
use App\Models\Loan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2027-01-01 10:00:00'));

function poolInvestor(int $cents): User
{
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);
    app(InvestmentService::class)->reinvest($user, $cents);

    return $user;
}

test('sponsors cannot apply for a loan', function () {
    $this->actingAs(User::factory()->sponsor()->create())
        ->post('/loans', ['amount' => '100'])
        ->assertForbidden();

    $this->assertDatabaseCount('loans', 0);
});

test('applying for a loan waits for approval at the current rate', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/loans', ['amount' => '5000'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/loans');
    PlatformSetting::current()->update(['borrower_rate' => 20]);

    expect($user->loans()->sole())
        ->status->toBe(LoanStatus::Pending)
        ->amount->toBe(500_000)
        ->annual_rate->toBe('18.00');
    expect($user->wallet()->balance)->toBe(0);
});

test('open loans and applications count towards the borrowing limit', function () {
    poolInvestor(10_000_000);
    $user = User::factory()->create();
    $service = app(LoanService::class);
    $service->approve($service->apply($user, 6_000_000), User::factory()->admin()->create());
    $service->apply($user, 3_000_000);

    $this->actingAs($user)
        ->post('/loans', ['amount' => '10000.01'])
        ->assertSessionHasErrors(['amount' => 'This is more than your remaining borrowing limit.']);

    $this->assertDatabaseCount('loans', 2);
    expect($service->remainingLimit($user))->toBe(1_000_000);
});

test('borrowers cannot approve loans', function () {
    poolInvestor(1_000_000);
    $user = User::factory()->create();
    $loan = app(LoanService::class)->apply($user, 500_000);

    $this->actingAs($user)->post("/admin/loans/{$loan->id}/approve")->assertForbidden();

    expect($loan->refresh()->status)->toBe(LoanStatus::Pending);
});

test('approving a loan pays it from the pool into the wallet once', function () {
    poolInvestor(1_000_000);
    $user = User::factory()->create();
    $loan = app(LoanService::class)->apply($user, 400_000);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post("/admin/loans/{$loan->id}/approve")
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/loans');
    $this->post("/admin/loans/{$loan->id}/approve")
        ->assertSessionHasErrors(['review' => 'This loan has already been reviewed.']);

    expect($loan->refresh())
        ->status->toBe(LoanStatus::Active)
        ->principal->toBe(400_000)
        ->next_due_on->toDateString()->toBe('2027-02-01');
    expect($user->wallet()->balance)->toBe(400_000);
    expect(Account::pool()->balance)->toBe(600_000);
});

test('cash promised to approved withdrawals cannot be lent', function () {
    PlatformSetting::current()->update(['investment_lock_days' => 0]);
    $investor = poolInvestor(1_000_000);
    $admin = User::factory()->admin()->create();
    $loans = app(LoanService::class);
    $loans->approve($loans->apply(User::factory()->create(), 400_000), $admin);
    $investments = app(InvestmentService::class);
    $investments->approveWithdrawal($investments->requestWithdrawal($investor->investments()->sole(), 700_000), $admin);
    $loan = $loans->apply(User::factory()->create(), 100_000);

    $this->actingAs($admin)
        ->post("/admin/loans/{$loan->id}/approve")
        ->assertSessionHasErrors(['review' => 'The pool does not have enough free cash for this loan.']);

    expect($loan->refresh()->status)->toBe(LoanStatus::Pending);
    expect(Account::pool()->balance)->toBe(600_000);
});

test('admins can reject a loan with a reason', function () {
    $loan = app(LoanService::class)->apply(User::factory()->create(), 100_000);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/loans/{$loan->id}/reject", ['reason' => 'Income not verified.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/loans');

    expect($loan->refresh())
        ->status->toBe(LoanStatus::Rejected)
        ->rejection_reason->toBe('Income not verified.');
});

test('admins see what an applicant already owes', function () {
    poolInvestor(1_000_000);
    $user = User::factory()->create();
    $service = app(LoanService::class);
    $service->approve($service->apply($user, 400_000), User::factory()->admin()->create());
    $service->apply($user, 100_000);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/loans')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/loans')
            ->where('lendableCash', 600_000)
            ->where('totalLent', 400_000)
            ->has('pendingLoans', 1)
            ->where('pendingLoans.0.already_owed', 400_000)
            ->where('pendingLoans.0.has_overdue_loan', false)
            ->has('activeLoans', 1));
});

test('users with an open loan cannot delete their account', function () {
    $user = User::factory()->create();
    app(LoanService::class)->apply($user, 100_000);

    $this->actingAs($user)
        ->delete('/settings/profile', ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'Close your loans and loan applications before deleting your account.']);

    $this->assertModelExists($user);
    expect(Loan::count())->toBe(1);
});
