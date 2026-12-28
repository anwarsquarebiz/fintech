<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\InvestmentPayment;
use App\Services\InvestmentPaymentService;
use Illuminate\Console\Command;

class CheckInvestmentPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'investments:check-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check open payments with NOWPayments and invest the money that has arrived';

    /**
     * Execute the console command.
     */
    public function handle(InvestmentPaymentService $payments): int
    {
        InvestmentPayment::query()
            ->whereIn('status', PaymentStatus::open())
            ->whereNotNull('gateway_id')
            ->eachById(function (InvestmentPayment $payment) use ($payments): void {
                try {
                    $payments->sync($payment);
                } catch (PaymentGatewayException $exception) {
                    report($exception);
                }
            });

        $this->info('Payments are up to date.');

        return self::SUCCESS;
    }
}
