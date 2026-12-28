<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SponsorStoreRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SponsorController extends Controller
{
    /**
     * Show all sponsors with the number of users they referred.
     */
    public function index(): Response
    {
        return Inertia::render('admin/sponsors', [
            'sponsors' => User::query()
                ->where('role', UserRole::Sponsor)
                ->withCount('referredUsers')
                ->latest('id')
                ->get(['id', 'name', 'email', 'referral_code']),
        ]);
    }

    /**
     * Create a sponsor account.
     */
    public function store(SponsorStoreRequest $request): RedirectResponse
    {
        $sponsor = new User($request->validated());
        $sponsor->role = UserRole::Sponsor;
        $sponsor->save();

        return to_route('admin.sponsors.index');
    }
}
