<?php

namespace App\Http\Controllers\Sponsor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReferralController extends Controller
{
    /**
     * Show the sponsor's referral link and the users who joined through it.
     */
    public function index(Request $request): Response
    {
        $sponsor = $request->user();

        return Inertia::render('sponsor/referrals', [
            'referralUrl' => route('register', ['ref' => $sponsor->referral_code]),
            'referredUsers' => $sponsor->referredUsers()
                ->latest('id')
                ->get(['id', 'name', 'created_at']),
        ]);
    }
}
