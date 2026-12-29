<?php

use App\Enums\LedgerTransactionType;
use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Services\Ledger;
use Inertia\Testing\AssertableInertia as Assert;

function missedDeposit(array $overrides = []): array
{
    return [
        'amount' => '5000',
        'source' => 'missed_deposit',
        'payment_reference' => 'utr 1234 abc',
        'received_on' => today()->toDateString(),
        'note' => 'UPI payment did not reach the wallet.',
        ...$overrides,
    ];
}

test('only admins can invest for a customer', function (string $role) {
    $investor = User::factory()->create();
    $user = $role === 'sponsor' ? User::factory()->sponsor()->create() : $investor;

    $this->actingAs($user)->post("/admin/investors/{$investor->id}/investments", missedDeposit())->assertForbidden();

    $this->assertDatabaseCount('investments', 0);
})->with(['sponsor', 'user']);

test('a missed deposit is credited and invested with a record of who added it', function () {
    $admin = User::factory()->admin()->create();
    $investor = User::factory()->create();

    $this->actingAs($admin)
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit())
        ->assertSessionHasNoErrors()
        ->assertRedirect("/admin/investors/{$investor->id}");

    expect($investor->investments()->sole())
        ->principal->toBe(500_000)
        ->annual_rate->toBe('10.00')
        ->recorded_by->toBe($admin->id)
        ->payment_reference->toBe('UTR1234ABC')
        ->admin_note->toBe('UPI payment did not reach the wallet.');
    expect($investor->wallet()->balance)->toBe(0);
    expect(Account::external()->balance)->toBe(-500_000);
    expect(Account::pool()->balance)->toBe(500_000);
    expect((int) LedgerEntry::sum('amount'))->toBe(0);
});

test('the same payment cannot be added twice', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->post('/admin/investors/'.User::factory()->create()->id.'/investments', missedDeposit());

    $this->post('/admin/investors/'.User::factory()->create()->id.'/investments', missedDeposit(['payment_reference' => 'UTR1234abc']))
        ->assertSessionHasErrors(['payment_reference' => 'This payment has already been added.']);

    $this->assertDatabaseCount('investments', 1);
    expect(Account::external()->balance)->toBe(-500_000);
});

test('a missed deposit can be added without a reference or reason', function () {
    $admin = User::factory()->admin()->create();
    $investor = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $investor->wallet(), 900_000, LedgerTransactionType::Deposit);
    $details = missedDeposit(['payment_reference' => ' ', 'note' => '']);

    $this->actingAs($admin)->post("/admin/investors/{$investor->id}/investments", $details)->assertSessionHasNoErrors();
    $this->post("/admin/investors/{$investor->id}/investments", $details)->assertSessionHasNoErrors();

    expect($investor->investments()->first())
        ->principal->toBe(500_000)
        ->recorded_by->toBe($admin->id)
        ->payment_reference->toBeNull()
        ->admin_note->toBeNull();
    expect($investor->wallet()->balance)->toBe(900_000);
    expect(Account::external()->balance)->toBe(-1_900_000);
    $this->actingAs($investor)->get('/investments')->assertInertia(fn (Assert $page) => $page->where('investments.0.added_by_team', true));
});

test('a missed deposit needs the date it was received', function () {
    $investor = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit(['received_on' => '']))
        ->assertSessionHasErrors(['received_on' => 'Enter the date the payment was received.']);

    $this->assertDatabaseCount('ledger_entries', 0);
});

test('a missed deposit earns from the day it was received', function () {
    $this->travelTo('2026-12-27 10:00:00');
    $sponsor = User::factory()->sponsor()->create();
    $investor = User::factory()->create(['sponsor_id' => $sponsor->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit(['amount' => '36500', 'received_on' => '2026-12-17']))
        ->assertSessionHasNoErrors();

    $investment = $investor->investments()->sole();
    expect($investment->started_on->toDateString())->toBe('2026-12-17');
    expect($investment->locked_until->toDateString())->toBe('2027-03-17');
    expect($investment->next_payout_on->toDateString())->toBe('2027-01-17');
    expect($investment->accruedCents())->toBe(10_000);
    expect($investment->accruedCommissionCents())->toBe(2_000);
    expect($investor->wallet()->balance)->toBe(0);

    $this->travelTo('2027-01-17 10:00:00');
    $this->artisan('investments:process-returns')->assertSuccessful();
    expect($investor->wallet()->balance)->toBe(31_000);
    expect($sponsor->wallet()->balance)->toBe(6_200);
});

test('a payout already due on a missed deposit is paid at once', function () {
    $this->travelTo('2027-03-15 10:00:00');
    $investor = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit(['amount' => '36500', 'received_on' => '2027-02-13']))
        ->assertSessionHasNoErrors();

    expect($investor->wallet()->balance)->toBe(30_000);
    expect($investor->investments()->sole()->next_payout_on->toDateString())->toBe('2027-04-13');
});

test('the payment date must be within the last 30 days', function (int $daysAgo, ?string $error) {
    $this->travelTo('2026-12-27 10:00:00');
    $investor = User::factory()->create();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit(['received_on' => today()->subDays($daysAgo)->toDateString()]));

    $error === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors(['received_on' => $error]);
    $this->assertDatabaseCount('investments', $error === null ? 1 : 0);
})->with([
    'tomorrow' => [-1, 'The payment date cannot be in the future.'],
    '30 days ago' => [30, null],
    '31 days ago' => [31, 'The payment date cannot be more than 30 days ago.'],
]);

test('investing from the wallet always starts today', function () {
    $investor = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $investor->wallet(), 500_000, LedgerTransactionType::Deposit);

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit(['source' => 'wallet', 'received_on' => today()->subDays(10)->toDateString()]))
        ->assertSessionHasNoErrors();

    expect($investor->investments()->sole()->started_on->toDateString())->toBe(today()->toDateString());
});

test('investing from the wallet cannot exceed its balance', function () {
    $investor = User::factory()->create();
    app(Ledger::class)->transfer(Account::external(), $investor->wallet(), 500_000, LedgerTransactionType::Deposit);
    $this->actingAs(User::factory()->admin()->create());
    $fromWallet = ['source' => 'wallet', 'payment_reference' => null];

    $this->post("/admin/investors/{$investor->id}/investments", missedDeposit([...$fromWallet, 'amount' => '5000.01']))
        ->assertSessionHasErrors(['amount' => "This is more than the investor's available balance."]);
    $this->assertDatabaseCount('investments', 0);

    $this->post("/admin/investors/{$investor->id}/investments", missedDeposit($fromWallet))->assertSessionHasNoErrors();
    expect($investor->wallet()->balance)->toBe(0);
    expect(Account::external()->balance)->toBe(-500_000);
});

test('admins can add a missed deposit for a sponsor', function () {
    $sponsor = User::factory()->sponsor()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$sponsor->id}/investments", missedDeposit())
        ->assertSessionHasNoErrors()
        ->assertRedirect("/admin/investors/{$sponsor->id}");

    expect($sponsor->investments()->sole()->principal)->toBe(500_000);
    $this->get("/admin/investors/{$sponsor->id}")->assertOk();
});

test('admins cannot invest for another admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$admin->id}/investments", missedDeposit())
        ->assertNotFound();

    $this->assertDatabaseCount('investments', 0);
});

test('admins can search customers and sponsors by name or email', function () {
    $match = User::factory()->create(['name' => 'Asha Pillai', 'email' => 'asha@example.com']);
    User::factory()->create(['name' => 'Someone Else', 'email' => 'other@example.com']);
    $sponsor = User::factory()->sponsor()->create(['name' => 'Asha Sponsor']);
    User::factory()->admin()->create(['name' => 'Asha Admin']);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/investors?search=asha')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/investors')
            ->has('investors.data', 2)
            ->where('investors.data.0.id', $match->id)
            ->where('investors.data.0.is_sponsor', false)
            ->where('investors.data.1.id', $sponsor->id)
            ->where('investors.data.1.is_sponsor', true));
});

test('the customer sees that the team added the investment', function () {
    $investor = User::factory()->create();
    $this->actingAs(User::factory()->admin()->create())
        ->post("/admin/investors/{$investor->id}/investments", missedDeposit());

    $this->actingAs($investor)
        ->get('/investments')
        ->assertInertia(fn (Assert $page) => $page
            ->where('investments.0.added_by_team', true)
            ->where('investments.0.payment_reference', 'UTR1234ABC')
            ->missing('investments.0.admin_note'));
});
