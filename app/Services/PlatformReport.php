<?php

namespace App\Services;

use App\Enums\LedgerTransactionType;
use App\Enums\LoanStatus;
use App\Models\Account;
use App\Models\Investment;
use App\Models\LedgerEntry;
use App\Models\Loan;
use Illuminate\Support\Carbon;

/**
 * What the admin receives and pays. All amounts are in cents.
 */
class PlatformReport
{
    private const MAX_MONTHS = 12;

    /**
     * Get the money received and paid in each month, newest first.
     *
     * @return list<array{month: string, interest_received: int, returns_paid: int, commission_paid: int, net: int}>
     */
    public function monthly(): array
    {
        $platform = Account::platform();
        $firstEntryAt = $platform->entries()->min('created_at');
        $firstMonth = Carbon::parse($firstEntryAt ?? now())->startOfMonth();
        $months = [];

        for ($month = now()->startOfMonth(); $month->gte($firstMonth) && count($months) < self::MAX_MONTHS; $month = $month->copy()->subMonth()) {
            $months[] = $this->month($platform, $month);
        }

        return $months;
    }

    /**
     * Get the position of the platform right now.
     *
     * @return array{invested: int, lent: int, idle_cash: int, returns_owed: int, commission_owed: int, interest_building: int, interest_overdue: int}
     */
    public function position(): array
    {
        $investments = Investment::query()->with('user')->whereNull('closed_at')->get();
        $loans = Loan::query()->where('status', LoanStatus::Active)->get();

        return [
            'invested' => $investments->sum('principal'),
            'lent' => $loans->sum('principal'),
            'idle_cash' => Account::pool()->balance,
            'returns_owed' => $investments->sum(fn (Investment $investment): int => $investment->accruedCents()),
            'commission_owed' => $investments->sum(fn (Investment $investment): int => $investment->accruedCommissionCents()),
            'interest_building' => $loans->sum(fn (Loan $loan): int => $loan->accruedCents()),
            'interest_overdue' => $loans->sum('interest_due'),
        ];
    }

    /**
     * Add up one month of the platform account.
     *
     * @return array{month: string, interest_received: int, returns_paid: int, commission_paid: int, net: int}
     */
    private function month(Account $platform, Carbon $month): array
    {
        $totals = LedgerEntry::query()
            ->join('ledger_transactions', 'ledger_transactions.id', '=', 'ledger_entries.ledger_transaction_id')
            ->where('ledger_entries.account_id', $platform->id)
            ->where('ledger_entries.created_at', '>=', $month)
            ->where('ledger_entries.created_at', '<', $month->copy()->addMonth())
            ->groupBy('ledger_transactions.type')
            ->selectRaw('ledger_transactions.type as type, sum(ledger_entries.amount) as total')
            ->toBase()
            ->pluck('total', 'type');

        return [
            'month' => $month->toDateString(),
            'interest_received' => (int) $totals->get(LedgerTransactionType::LoanInterest->value),
            'returns_paid' => -(int) $totals->get(LedgerTransactionType::InvestmentReturn->value),
            'commission_paid' => -(int) $totals->get(LedgerTransactionType::SponsorCommission->value),
            'net' => (int) $totals->sum(),
        ];
    }
}
