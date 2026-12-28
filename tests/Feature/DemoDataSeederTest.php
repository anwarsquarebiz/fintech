<?php

use App\Enums\LoanStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Account;
use App\Models\InvestmentWithdrawal;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Models\User;
use App\Services\PlatformReport;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Carbon;

test('demo data gives every screen something to show and keeps the ledger balanced', function () {
    $this->seed([DatabaseSeeder::class, DemoDataSeeder::class]);

    expect((int) LedgerEntry::sum('amount'))->toBe(0);
    Account::all()->each(fn (Account $account) => expect((int) $account->entries()->sum('amount'))->toBe($account->balance));

    expect(Loan::where('status', LoanStatus::Pending)->count())->toBe(1);
    expect(Loan::where('status', LoanStatus::Active)->where('interest_due', '>', 0)->count())->toBe(1);
    expect(InvestmentWithdrawal::orderBy('id')->pluck('status')->all())
        ->toBe([WithdrawalStatus::Paid, WithdrawalStatus::Rejected, WithdrawalStatus::Pending]);
    expect(User::firstWhere('email', 'sponsor@example.com')->wallet()->balance)->toBeGreaterThan(0);
    expect(count(app(PlatformReport::class)->monthly()))->toBeGreaterThanOrEqual(4);
    expect(Carbon::hasTestNow())->toBeFalse();
});

test('demo data is refused once money has moved', function () {
    $this->seed([DatabaseSeeder::class, DemoDataSeeder::class]);
    $entryCount = LedgerEntry::count();

    expect(fn () => $this->seed(DemoDataSeeder::class))
        ->toThrow(RuntimeException::class, 'Demo data can only be added before any money has moved.');

    expect(LedgerEntry::count())->toBe($entryCount);
});
