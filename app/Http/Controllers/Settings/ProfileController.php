<?php

namespace App\Http\Controllers\Settings;

use App\Enums\LoanStatus;
use App\Enums\PaymentStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile settings.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->investments()->whereNull('closed_at')->exists()) {
            throw ValidationException::withMessages(['password' => 'Withdraw your investments before deleting your account.']);
        }

        if ($user->investmentPayments()->whereNull('investment_id')->whereIn('status', [...PaymentStatus::open(), PaymentStatus::PartiallyPaid])->exists()) {
            throw ValidationException::withMessages(['password' => 'You have a payment in progress. Wait until it is settled before deleting your account.']);
        }

        if ($user->walletWithdrawals()->whereIn('status', WithdrawalStatus::open())->exists()) {
            throw ValidationException::withMessages(['password' => 'You have a withdrawal in progress. Wait until it is sent before deleting your account.']);
        }

        if ($user->loans()->whereIn('status', LoanStatus::open())->exists()) {
            throw ValidationException::withMessages(['password' => 'Close your loans and loan applications before deleting your account.']);
        }

        if ($user->wallet()->balance > 0) {
            throw ValidationException::withMessages(['password' => 'Withdraw your available balance before deleting your account.']);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
