<?php

use App\Http\Controllers\Admin\InvestorController;
use App\Http\Controllers\Admin\InvestorInvestmentController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\PlatformSettingController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\WalletWithdrawalController;
use App\Http\Controllers\Admin\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('platform-settings', [PlatformSettingController::class, 'edit'])->name('platform-settings.edit');
    Route::put('platform-settings', [PlatformSettingController::class, 'update'])->name('platform-settings.update');

    Route::get('investors', [InvestorController::class, 'index'])->name('investors.index');
    Route::get('investors/{investor}', [InvestorController::class, 'show'])->name('investors.show');
    Route::post('investors/{investor}/investments', [InvestorInvestmentController::class, 'store'])->name('investors.investments.store');

    Route::get('sponsors', [SponsorController::class, 'index'])->name('sponsors.index');
    Route::post('sponsors', [SponsorController::class, 'store'])->name('sponsors.store');

    Route::get('withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
    Route::post('withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
    Route::post('wallet-withdrawals/{withdrawal}/sent', [WalletWithdrawalController::class, 'sent'])->name('wallet-withdrawals.sent');
    Route::post('wallet-withdrawals/{withdrawal}/reject', [WalletWithdrawalController::class, 'reject'])->name('wallet-withdrawals.reject');

    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
    Route::post('loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
});
