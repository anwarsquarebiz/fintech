<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlatformSettingUpdateRequest;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PlatformSettingController extends Controller
{
    /**
     * Show the platform rates page.
     */
    public function edit(): Response
    {
        $settings = PlatformSetting::current();

        return Inertia::render('admin/platform-settings', [
            'settings' => [
                ...$settings->only([
                    'investor_rate',
                    'investor_rate_cap',
                    'borrower_rate',
                    'borrower_rate_cap',
                    'sponsor_share',
                    'investment_lock_days',
                ]),
                'minimum_investment' => $settings->minimumInvestmentDollars(),
                'borrowing_limit' => intdiv($settings->borrowing_limit, 100),
            ],
        ]);
    }

    /**
     * Update the platform rates.
     */
    public function update(PlatformSettingUpdateRequest $request): RedirectResponse
    {
        PlatformSetting::current()->update([
            ...$request->validated(),
            'minimum_investment' => $request->integer('minimum_investment') * 100,
            'borrowing_limit' => $request->integer('borrowing_limit') * 100,
        ]);

        return to_route('admin.platform-settings.edit');
    }
}
