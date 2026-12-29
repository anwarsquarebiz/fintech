<?php

use App\Http\Controllers\Sponsor\ReferralController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:sponsor'])->prefix('sponsor')->name('sponsor.')->group(function () {
    Route::get('referrals', [ReferralController::class, 'index'])->name('referrals.index');
    Route::get('referrals/{user}', [ReferralController::class, 'show'])->name('referrals.show');
});
