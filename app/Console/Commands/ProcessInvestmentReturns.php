<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Services\InvestmentService;
use Illuminate\Console\Command;

class ProcessInvestmentReturns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'investments:process-returns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add daily investment returns, pay monthly returns and pay queued withdrawals';

    /**
     * Execute the console command.
     */
    public function handle(InvestmentService $investments): int
    {
        Investment::query()
            ->whereNull('closed_at')
            ->eachById(fn (Investment $investment) => $investments->processReturns($investment));

        $investments->payApprovedWithdrawals();

        $this->info('Investment returns are up to date.');

        return self::SUCCESS;
    }
}
