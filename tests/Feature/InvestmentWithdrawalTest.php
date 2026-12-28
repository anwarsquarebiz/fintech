<?php

use App\Enums\LedgerTransactionType;
use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\Investment;
use App\Models\InvestmentWithdrawal;
use App\Models\User;
use App\Services\InvestmentService;
use App\Services\Ledger;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->travelTo('2027-01-01 10:00:00'));

function openInvestment(int $cents): Investment
{
    $user = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);

    return app(InvestmentService::class)->reinvest($user, $cents);
}

function lendOutPool(int $cents): void
{
    app(Ledger::class)->transfer(Account::pool(), Account::external(), $cents, LedgerTransactionType::Withdrawal);
}

test('locked investments cannot be withdrawn', function () {
    $investment = openInvestment(100_000);

    $this->travelTo('2027-03-31 23:59:00');
    $this->actingAs($investment->user)
        ->post("/investments/{$investment->id}/withdrawals", ['amount' => '100', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertSessionHasErrors(['amount' => 'This investment is locked until 1 Apr 2027.']);

    $this->assertDatabaseCount('investment_withdrawals', 0);
});

test('a withdrawal request waits for admin approval', function () {
    $investment = openInvestment(100_000);

    $this->travelTo('2027-04-01 00:00:00');
    $this->actingAs($investment->user)
        ->post("/investments/{$investment->id}/withdrawals", ['amount' => '400', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/investments');

    expect(InvestmentWithdrawal::sole()->status)->toBe(WithdrawalStatus::Pending);
    expect($investment->user->wallet()->balance)->toBe(0);
    expect(Account::pool()->balance)->toBe(100_000);
});

test('open requests cannot add up to more than the investment', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');
    app(InvestmentService::class)->requestWithdrawal($investment, 60_000);

    $this->actingAs($investment->user)
        ->post("/investments/{$investment->id}/withdrawals", ['amount' => '400.01', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertSessionHasErrors(['amount' => 'This is more than you can withdraw from this investment.']);

    $this->assertDatabaseCount('investment_withdrawals', 1);
});

test('users cannot withdraw from an investment they do not own', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');

    $this->actingAs(User::factory()->create())
        ->post("/investments/{$investment->id}/withdrawals", ['amount' => '100', 'usdt_address' => '0x52908400098527886E0F7030069857D2E4169EE7'])
        ->assertNotFound();

    $this->assertDatabaseCount('investment_withdrawals', 0);
});

test('investors cannot approve withdrawals', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');
    $withdrawal = app(InvestmentService::class)->requestWithdrawal($investment, 100_000);

    $this->actingAs($investment->user)
        ->post("/admin/withdrawals/{$withdrawal->id}/approve")
        ->assertForbidden();

    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Pending);
});

test('approving a full withdrawal pays the principal and remaining returns', function () {
    $investment = openInvestment(10_000_000);
    $this->travelTo('2027-04-01 00:00:00');
    $withdrawal = app(InvestmentService::class)->requestWithdrawal($investment, 10_000_000);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/withdrawals/{$withdrawal->id}/approve")
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/withdrawals');

    // Rs 1,00,000 plus 10% for 90 of 365 days, Rs 2,465.75.
    expect($investment->user->wallet()->balance)->toBe(10_246_575);
    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Paid);
    expect($investment->refresh())->principal->toBe(0)->closed_at->not->toBeNull();
});

test('a withdrawal cannot be reviewed twice', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');
    $admin = User::factory()->admin()->create();
    $withdrawal = app(InvestmentService::class)->requestWithdrawal($investment, 40_000);
    app(InvestmentService::class)->approveWithdrawal($withdrawal, $admin);

    $this->actingAs($admin)
        ->post("/admin/withdrawals/{$withdrawal->id}/approve")
        ->assertSessionHasErrors(['review' => 'This withdrawal has already been reviewed.']);

    expect($investment->user->wallet()->balance)->toBe(40_000);
    expect($investment->refresh()->principal)->toBe(60_000);
});

test('approved withdrawals wait in order until the pool has enough cash', function () {
    $first = openInvestment(100_000);
    $second = openInvestment(20_000);
    lendOutPool(90_000);
    $this->travelTo('2027-04-01 00:00:00');
    $admin = User::factory()->admin()->create();
    $service = app(InvestmentService::class);
    $firstRequest = $service->requestWithdrawal($first, 50_000);
    $secondRequest = $service->requestWithdrawal($second, 10_000);

    $service->approveWithdrawal($secondRequest, $admin);
    expect($secondRequest->refresh()->status)->toBe(WithdrawalStatus::Paid);

    $thirdRequest = $service->requestWithdrawal($second, 10_000);
    $service->approveWithdrawal($firstRequest, $admin);
    $service->approveWithdrawal($thirdRequest, $admin);
    expect($firstRequest->refresh()->status)->toBe(WithdrawalStatus::Approved);
    expect($thirdRequest->refresh()->status)->toBe(WithdrawalStatus::Approved);
    expect($first->refresh()->principal)->toBe(100_000);

    openInvestment(40_000);

    expect($firstRequest->refresh()->status)->toBe(WithdrawalStatus::Paid);
    expect($thirdRequest->refresh()->status)->toBe(WithdrawalStatus::Paid);
    expect(Account::pool()->balance)->toBe(0);
});

test('rejecting a withdrawal needs a reason and keeps the money invested', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');
    $withdrawal = app(InvestmentService::class)->requestWithdrawal($investment, 100_000);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post("/admin/withdrawals/{$withdrawal->id}/reject", ['reason' => ''])
        ->assertSessionHasErrors('reason');
    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Pending);

    $this->post("/admin/withdrawals/{$withdrawal->id}/reject", ['reason' => 'Please confirm your details.'])
        ->assertSessionHasNoErrors();

    expect($withdrawal->refresh())
        ->status->toBe(WithdrawalStatus::Rejected)
        ->rejection_reason->toBe('Please confirm your details.');
    expect($investment->refresh()->withdrawablePrincipal())->toBe(100_000);
});

test('admins see open requests with the pool balance', function () {
    $investment = openInvestment(100_000);
    $this->travelTo('2027-04-01 00:00:00');
    app(InvestmentService::class)->requestWithdrawal($investment, 40_000);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/withdrawals')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/withdrawals')
            ->where('poolBalance', 100_000)
            ->has('openWithdrawals', 1)
            ->where('openWithdrawals.0.investor', $investment->user->name)
            ->where('openWithdrawals.0.status', 'pending'));
});
