<?php

namespace Database\Seeders;

use App\Enums\LedgerTransactionType;
use App\Enums\LoanStatus;
use App\Models\Account;
use App\Models\Investment;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Models\User;
use App\Models\WalletWithdrawal;
use App\Services\InvestmentService;
use App\Services\Ledger;
use App\Services\LoanService;
use App\Services\WalletWithdrawalService;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Replays five months of activity through the real services, so that every
 * balance and report is consistent. All amounts here are in dollars.
 */
class DemoDataSeeder extends Seeder
{
    private User $admin;

    public function __construct(private Ledger $ledger, private InvestmentService $investments, private LoanService $loans, private WalletWithdrawalService $walletWithdrawals) {}

    /**
     * Seed the demo activity.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data cannot be added in production.');
        }

        if (LedgerEntry::query()->exists()) {
            throw new RuntimeException('Demo data can only be added before any money has moved.');
        }

        $today = today();
        $start = $today->copy()->subMonthsNoOverflow(5);
        $lastDay = (int) $start->diffInDays($today);

        try {
            DB::transaction(function () use ($start, $lastDay): void {
                Carbon::setTestNow($start->copy()->setTime(9, 0));
                $timeline = $this->timeline($lastDay);

                for ($day = 0; $day <= $lastDay; $day++) {
                    Carbon::setTestNow($start->copy()->addDays($day)->setTime(0, 5));
                    $this->processDueMoney();

                    foreach ($timeline[$day] ?? [] as $event) {
                        Carbon::setTestNow($start->copy()->addDays($day)->setTime(10, 0));
                        $event();
                    }
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Get what happens on each day, counted from the start.
     *
     * @return array<int, list<Closure(): void>>
     */
    private function timeline(int $lastDay): array
    {
        $this->admin = $this->person('Test Admin', 'admin@example.com', 'admin');
        $testUser = $this->person('Test User', 'test@example.com');
        $firstSponsor = $this->person('Test Sponsor', 'sponsor@example.com', 'sponsor');
        $secondSponsor = $this->person('Kavya Menon', 'sponsor2@example.com', 'sponsor');

        $aarav = $this->person('Aarav Shah', 'investor1@example.com', sponsor: $firstSponsor);
        $diya = $this->person('Diya Kapoor', 'investor2@example.com', sponsor: $firstSponsor);
        $rohan = $this->person('Rohan Iyer', 'investor3@example.com', sponsor: $secondSponsor);
        $meera = $this->person('Meera Joshi', 'investor4@example.com');
        $kabir = $this->person('Kabir Singh', 'investor5@example.com', sponsor: $secondSponsor);
        $ananya = $this->person('Ananya Rao', 'investor6@example.com', sponsor: $firstSponsor);

        $vikram = $this->person('Vikram Patel', 'borrower1@example.com');
        $sneha = $this->person('Sneha Gupta', 'borrower2@example.com', sponsor: $firstSponsor);
        $arjun = $this->person('Arjun Reddy', 'borrower3@example.com');
        $ishaan = $this->person('Ishaan Das', 'borrower4@example.com');
        $nisha = $this->person('Nisha Verma', 'borrower5@example.com', sponsor: $secondSponsor);
        $farhan = $this->person('Farhan Ali', 'borrower6@example.com');
        $tara = $this->person('Tara Bose', 'borrower7@example.com');

        return [
            0 => [fn () => $this->invest($aarav, 100_000)],
            3 => [fn () => $this->invest($diya, 80_000)],
            7 => [fn () => $this->borrow($vikram, 90_000)],
            10 => [fn () => $this->invest($rohan, 120_000)],
            14 => [fn () => $this->borrow($sneha, 70_000)],
            15 => [fn () => $this->invest($testUser, 50_000)],
            20 => [fn () => $this->invest($meera, 60_000)],
            // Arjun keeps too little in the wallet and falls behind on interest.
            25 => [fn () => $this->borrow($arjun, 100_000, keep: 3_500)],
            30 => [fn () => $this->borrow($tara, 30_000)],
            45 => [fn () => $this->invest($kabir, 150_000)],
            50 => [fn () => $this->borrow($ishaan, 80_000)],
            60 => [fn () => $this->borrow($nisha, 100_000)],
            75 => [fn () => $this->repay($vikram, 40_000)],
            90 => [fn () => $this->rejectLoan($farhan, 100_000, 'Please apply for a smaller amount first.')],
            95 => [fn () => $this->withdraw($aarav, 30_000, approve: true)],
            100 => [fn () => $this->invest($ananya, 70_000)],
            110 => [fn () => $this->repay($sneha)],
            120 => [fn () => $this->withdraw($rohan, 50_000, rejectionReason: 'Please confirm your USDT address first.')],
            // Left open for the admin to review.
            $lastDay - 1 => [
                fn () => $this->withdraw($diya, 20_000),
                fn () => $this->walletWithdrawals->request($testUser, 50_000, $this->usdtAddress($testUser)),
                fn () => $this->loans->apply($farhan, $this->allowedLoan($farhan, 50_000)),
            ],
        ];
    }

    /**
     * Do the work of the two daily commands, skipping accounts with nothing due.
     */
    private function processDueMoney(): void
    {
        Loan::query()
            ->where('status', LoanStatus::Active)
            ->where(fn ($query) => $query->where('next_due_on', '<=', today())->orWhere('interest_due', '>', 0))
            ->get()
            ->each(fn (Loan $loan) => $this->loans->processInterest($loan));

        Investment::query()
            ->whereNull('closed_at')
            ->where('next_payout_on', '<=', today())
            ->get()
            ->each(fn (Investment $investment) => $this->investments->processReturns($investment));

        $this->investments->payApprovedWithdrawals();
    }

    /**
     * Find a person by email, or create them with the password "password".
     */
    private function person(string $name, string $email, ?string $role = null, ?User $sponsor = null): User
    {
        $factory = User::factory();

        if ($role !== null) {
            $factory = $factory->{$role}();
        }

        return User::firstWhere('email', $email)
            ?? $factory->create(['name' => $name, 'email' => $email, 'sponsor_id' => $sponsor?->id]);
    }

    private function deposit(User $user, int $cents): void
    {
        $this->ledger->transfer(Account::external(), $user->wallet(), $cents, LedgerTransactionType::Deposit);
    }

    private function invest(User $user, int $dollars): void
    {
        $this->investments->open($user, $dollars * 100);
    }

    /**
     * Take a loan and spend it, keeping some in the wallet for the interest.
     */
    private function borrow(User $user, int $dollars, ?int $keep = null): void
    {
        $amount = $this->allowedLoan($user, $dollars);
        $this->loans->approve($this->loans->apply($user, $amount), $this->admin);

        $spent = $amount - ($keep === null ? intdiv($amount, 10) : min($amount, $keep * 100));

        if ($spent > 0) {
            $this->ledger->transfer($user->wallet(), Account::external(), $spent, LedgerTransactionType::Withdrawal);
        }
    }

    /**
     * Get the loan amount in cents, kept within the borrowing limit.
     */
    private function allowedLoan(User $user, int $dollars): int
    {
        $amount = min($dollars * 100, $this->loans->remainingLimit($user));

        if ($amount === 0) {
            throw new RuntimeException('Set a borrowing limit above zero before adding demo data.');
        }

        return $amount;
    }

    private function rejectLoan(User $user, int $dollars, string $reason): void
    {
        $this->loans->reject($this->loans->apply($user, $this->allowedLoan($user, $dollars)), $this->admin, $reason);
    }

    /**
     * Repay part of the user's loan, or all of it when no amount is given.
     */
    private function repay(User $user, ?int $dollars = null): void
    {
        $loan = $user->loans()->where('status', LoanStatus::Active)->firstOrFail();
        $amount = min($dollars === null ? PHP_INT_MAX : $dollars * 100, $loan->payoffAmount());

        $this->deposit($user, $amount);
        $this->loans->repay($loan, $amount);
    }

    /**
     * Get a made-up address for a demo user.
     */
    private function usdtAddress(User $user): string
    {
        return '0x'.substr(hash('sha256', $user->email), 0, 40);
    }

    /**
     * Request a withdrawal, unless the lock period in the settings is still running.
     */
    private function withdraw(User $user, int $dollars, bool $approve = false, ?string $rejectionReason = null): void
    {
        $investment = $user->investments()->firstOrFail();

        if ($investment->isLocked()) {
            return;
        }

        $withdrawal = $this->investments->requestWithdrawal($investment, $dollars * 100, $this->usdtAddress($user));

        if ($approve) {
            $this->investments->approveWithdrawal($withdrawal, $this->admin);
            $user->walletWithdrawals()->get()->each(fn (WalletWithdrawal $transfer) => $this->walletWithdrawals->markSent($transfer, $this->admin, '0x'.hash('sha256', "demo-{$transfer->id}")));
        }

        if ($rejectionReason !== null) {
            $this->investments->rejectWithdrawal($withdrawal, $this->admin, $rejectionReason);
        }
    }
}
