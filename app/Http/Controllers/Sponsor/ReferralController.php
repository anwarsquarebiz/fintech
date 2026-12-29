<?php

namespace App\Http\Controllers\Sponsor;

use App\Http\Controllers\Controller;
use App\Models\Investment;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReferralController extends Controller
{
    /**
     * Show the sponsor's referral link and the users who joined through it, with what each has invested now.
     */
    public function index(Request $request): Response
    {
        $sponsor = $request->user();

        return Inertia::render('sponsor/referrals', [
            'referralUrl' => route('register', ['ref' => $sponsor->referral_code]),
            'referredUsers' => $sponsor->referredUsers()
                ->withSum('investments as invested', 'principal')
                ->latest('id')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'created_at' => $user->created_at,
                    'invested' => (int) $user->invested,
                ]),
        ]);
    }

    /**
     * Show the investment history of one of the sponsor's own users.
     */
    public function show(Request $request, User $user): Response
    {
        abort_unless($user->sponsor_id === $request->user()->id, 404);

        return Inertia::render('sponsor/referral', [
            'referredUser' => $user->only(['id', 'name', 'created_at']),
            'investments' => $user->investments()
                ->latest('started_on')
                ->latest('id')
                ->get()
                ->map(fn (Investment $investment): array => [
                    'id' => $investment->id,
                    'amount' => $investment->amount,
                    'principal' => $investment->principal,
                    'commission_paid' => $investment->commission_paid,
                    'started_on' => $investment->started_on->toDateString(),
                ]),
        ]);
    }
}
