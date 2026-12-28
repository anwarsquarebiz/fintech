<?php

use App\Enums\LedgerTransactionType;
use App\Enums\LoanStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;

beforeEach(fn () => $this->travelTo('2027-01-01 10:00:00'));

/**
 * Lend a new borrower the whole pool, leaving the money in their wallet.
 */
function activeLoan(int $cents): Loan
{
    $investor = User::factory()->create();
    addToWallet($investor, $cents);
    app(InvestmentService::class)->reinvest($investor, $cents);

    $service = app(LoanService::class);
    $loan = $service->apply(User::factory()->create(), $cents);
    $service->approve($loan, User::factory()->admin()->create());

    return $loan->refresh();
}

function addToWallet(User $user, int $cents): void
{
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);
}

test('interest is collected from the wallet once a month', function () {
    $loan = activeLoan(10_000_000);

    $this->travelTo('2027-01-31 00:05:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    expect($loan->refresh()->interest_paid)->toBe(0);

    $this->travelTo('2027-02-01 00:05:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    $this->artisan('loans:process-interest')->assertSuccessful();

    // Rs 1,00,000 at 18% for 31 of 365 days is Rs 1,528.76.
    expect($loan->refresh())
        ->interest_paid->toBe(152_876)
        ->interest_due->toBe(0)
        ->principal->toBe(10_000_000)
        ->next_due_on->toDateString()->toBe('2027-03-01');
    expect(Account::platform()->balance)->toBe(152_876);
    expect($loan->user->wallet()->balance)->toBe(9_847_124);
});

test('unpaid interest stays owed without earning interest', function () {
    $loan = activeLoan(10_000_000);
    app(Ledger::class)->transfer($loan->user->wallet(), Account::external(), 9_947_124, LedgerTransactionType::Withdrawal);

    $this->travelTo('2027-02-01 00:05:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    expect($loan->refresh())->interest_paid->toBe(52_876)->interest_due->toBe(100_000);
    expect($loan->isOverdue())->toBeTrue();

    $this->travelTo('2027-03-01 00:05:00');
    $this->artisan('loans:process-interest')->assertSuccessful();

    // Rs 1,000 overdue plus Rs 1,380.82 for 28 days on the principal alone.
    expect($loan->refresh()->interest_due)->toBe(238_082);

    addToWallet($loan->user, 300_000);
    $this->artisan('loans:process-interest')->assertSuccessful();
    expect($loan->refresh()->interest_due)->toBe(0);
});

test('a part repayment clears overdue interest before principal', function () {
    $loan = activeLoan(10_000_000);
    app(Ledger::class)->transfer($loan->user->wallet(), Account::external(), 10_000_000, LedgerTransactionType::Withdrawal);
    $this->travelTo('2027-02-01 00:05:00');
    $this->artisan('loans:process-interest')->assertSuccessful();
    addToWallet($loan->user, 1_152_876);

    $this->actingAs($loan->user)
        ->post("/loans/{$loan->id}/repayments", ['amount' => '11528.76'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/loans');

    expect($loan->refresh())
        ->interest_due->toBe(0)
        ->principal->toBe(9_000_000)
        ->status->toBe(LoanStatus::Active);
    expect(Account::pool()->balance)->toBe(1_000_000);
    expect(Account::platform()->balance)->toBe(152_876);
});

test('repaying in full includes the interest up to today and closes the loan', function () {
    $loan = activeLoan(10_000_000);
    addToWallet($loan->user, 100_000);
    $this->travelTo('2027-01-11 09:00:00');

    // Ten days at 18% on Rs 1,00,000 is Rs 493.15.
    $this->actingAs($loan->user)
        ->post("/loans/{$loan->id}/repayments", ['amount' => '100493.16'])
        ->assertSessionHasErrors(['amount' => 'This is more than you owe on this loan.']);
    $this->post("/loans/{$loan->id}/repayments", ['amount' => '100493.15'])
        ->assertSessionHasNoErrors();

    expect($loan->refresh())
        ->status->toBe(LoanStatus::Repaid)
        ->principal->toBe(0)
        ->interest_paid->toBe(49_315);
    expect(Account::pool()->balance)->toBe(10_000_000);
    expect((int) LedgerEntry::sum('amount'))->toBe(0);
});

test('borrowers cannot repay more than their wallet balance', function () {
    $loan = activeLoan(100_000);
    app(Ledger::class)->transfer($loan->user->wallet(), Account::external(), 60_000, LedgerTransactionType::Withdrawal);

    $this->actingAs($loan->user)
        ->post("/loans/{$loan->id}/repayments", ['amount' => '500'])
        ->assertSessionHasErrors(['amount' => 'This is more than your available balance.']);

    expect($loan->refresh()->principal)->toBe(100_000);
    expect($loan->user->wallet()->balance)->toBe(40_000);
});

test('users cannot repay a loan they do not own', function () {
    $loan = activeLoan(100_000);

    $this->actingAs(User::factory()->create())
        ->post("/loans/{$loan->id}/repayments", ['amount' => '100'])
        ->assertNotFound();

    expect($loan->refresh()->principal)->toBe(100_000);
});

test('a repayment pays withdrawals that were waiting for cash', function () {
    PlatformSetting::current()->update(['investment_lock_days' => 0]);
    $loan = activeLoan(100_000);
    $investment = User::whereHas('investments')->sole()->investments()->sole();
    $investments = app(InvestmentService::class);
    $withdrawal = $investments->requestWithdrawal($investment, 100_000);
    $investments->approveWithdrawal($withdrawal, User::factory()->admin()->create());
    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Approved);

    $this->actingAs($loan->user)
        ->post("/loans/{$loan->id}/repayments", ['amount' => '1000'])
        ->assertSessionHasNoErrors();

    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Paid);
    expect($investment->user->wallet()->balance)->toBe(100_000);
});
