<?php

namespace App\Http\Controllers;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Investment;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InvestmentPaymentService;
use App\Services\PlatformReport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard for the user's role.
     */
    public function __invoke(Request $request, PlatformReport $report, InvestmentPaymentService $payments): Response
    {
        return match ($request->user()->role) {
            UserRole::Admin => Inertia::render('admin/dashboard', [
                'months' => $report->monthly(),
                'position' => $report->position(),
            ]),
            UserRole::Sponsor => $this->sponsor($request->user(), $payments),
            UserRole::User => $this->user($request->user(), $payments),
        };
    }

    private function sponsor(User $sponsor, InvestmentPaymentService $payments): Response
    {
        $ownInvestments = $sponsor->investments()->get();
        $settings = PlatformSetting::current();
        $investments = Investment::query()->with('user')->whereRelation('user', 'sponsor_id', $sponsor->id)->get();

        return Inertia::render('sponsor/dashboard', [
            'walletBalance' => $sponsor->wallet()->balance,
            'userCount' => $sponsor->referredUsers()->count(),
            'invested' => $investments->sum('principal'),
            'commissionPaid' => $investments->sum('commission_paid'),
            'commissionBuilding' => $investments->sum(fn (Investment $investment): int => $investment->accruedCommissionCents()),
            'investorRate' => $settings->investor_rate,
            'lockDays' => $settings->investment_lock_days,
            'minimumInvestment' => $settings->minimumInvestmentDollars(),
            'paymentOptions' => $payments->options(),
            'ownInvested' => $ownInvestments->sum('principal'),
            'ownReturnsPaid' => $ownInvestments->sum('returns_paid'),
            'ownReturnsBuilding' => $ownInvestments->sum(fn (Investment $investment): int => $investment->accruedCents()),
        ]);
    }

    private function user(User $user, InvestmentPaymentService $payments): Response
    {
        $investments = $user->investments()->get();
        $wallet = $user->wallet();
        $settings = PlatformSetting::current();
        $loans = $user->loans()->where('status', LoanStatus::Active)->get();

        return Inertia::render('dashboard', [
            'investorRate' => $settings->investor_rate,
            'lockDays' => $settings->investment_lock_days,
            'minimumInvestment' => $settings->minimumInvestmentDollars(),
            'paymentOptions' => $payments->options(),
            'walletBalance' => $wallet->balance,
            'invested' => $investments->sum('principal'),
            'returnsPaid' => $investments->sum('returns_paid'),
            'returnsBuilding' => $investments->sum(fn (Investment $investment): int => $investment->accruedCents()),
            'nextPayout' => $this->nextPayout($investments->whereNull('closed_at')),
            'recentEntries' => $wallet->entries()
                ->with('transaction')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (LedgerEntry $entry): array => $entry->forWallet()),
            'borrowed' => $loans->sum('principal'),
            'interestBuilding' => $loans->sum(fn (Loan $loan): int => $loan->accruedCents()),
            'interestOverdue' => $loans->sum('interest_due'),
        ]);
    }

    /**
     * Get the date of the next payout and what all investments due that day will pay.
     *
     * @param  Collection<int, Investment>  $investments
     * @return array{date: string, amount: int}|null
     */
    private function nextPayout(Collection $investments): ?array
    {
        $date = $investments->min('next_payout_on');

        if ($date === null) {
            return null;
        }

        return [
            'date' => $date->toDateString(),
            'amount' => $investments
                ->filter(fn (Investment $investment): bool => $investment->next_payout_on->equalTo($date))
                ->sum(fn (Investment $investment): int => $investment->accruedCentsOn($date)),
        ];
    }
}
