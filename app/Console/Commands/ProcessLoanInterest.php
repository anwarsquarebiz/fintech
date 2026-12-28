<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Console\Command;

class ProcessLoanInterest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'loans:process-interest';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add daily loan interest and collect the interest that is due';

    /**
     * Execute the console command.
     */
    public function handle(LoanService $loans): int
    {
        Loan::query()
            ->where('status', LoanStatus::Active)
            ->eachById(fn (Loan $loan) => $loans->processInterest($loan));

        $this->info('Loan interest is up to date.');

        return self::SUCCESS;
    }
}
