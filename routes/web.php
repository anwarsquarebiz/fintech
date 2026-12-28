<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\InvestmentPaymentController;
use App\Http\Controllers\InvestmentWithdrawalController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanRepaymentController;
use App\Http\Controllers\NowPaymentsWebhookController;
use App\Http\Controllers\WalletController;
use App\Http\Requests\InvestmentRequest;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $settings = PlatformSetting::current();

    return Inertia::render('welcome', [
        'investorRate' => $settings->investor_rate,
        'lockDays' => $settings->investment_lock_days,
        'minimumInvestment' => InvestmentRequest::MINIMUM_DOLLARS,
    ]);
})->name('home');

Route::post('webhooks/nowpayments', NowPaymentsWebhookController::class)->name('webhooks.nowpayments');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'role:user,sponsor'])->group(function () {
    Route::get('wallet', [WalletController::class, 'show'])->name('wallet.show');
    Route::post('wallet/withdraw', [WalletController::class, 'withdraw'])->name('wallet.withdraw');
});

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::post('wallet/deposit', [WalletController::class, 'deposit'])->name('wallet.deposit');

    Route::get('investments', [InvestmentController::class, 'index'])->name('investments.index');
    Route::post('investments', [InvestmentController::class, 'store'])->name('investments.store');
    Route::post('investments/reinvest', [InvestmentController::class, 'reinvest'])->name('investments.reinvest');
    Route::post('investments/{investment}/withdrawals', [InvestmentWithdrawalController::class, 'store'])->name('investments.withdrawals.store');

    Route::get('payments/{payment}', [InvestmentPaymentController::class, 'show'])->name('payments.show');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [LoanController::class, 'store'])->middleware('borrowing')->name('loans.store');
    Route::post('loans/{loan}/repayments', [LoanRepaymentController::class, 'store'])->name('loans.repayments.store');
});

require __DIR__.'/admin.php';
require __DIR__.'/sponsor.php';
require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
