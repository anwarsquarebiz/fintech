<?php

use App\Models\PlatformSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function platformRates(array $overrides = []): array
{
    return [
        'investor_rate' => '9.50',
        'investor_rate_cap' => '11.00',
        'borrower_rate' => '20.25',
        'borrower_rate_cap' => '22.00',
        'sponsor_share' => '30.00',
        'investment_lock_days' => 60,
        'minimum_investment' => 500,
        'borrowing_limit' => 50_000,
        ...$overrides,
    ];
}

test('guests are redirected from platform settings to login', function () {
    $this->get('/admin/platform-settings')->assertRedirect('/login');
});

test('sponsors cannot change platform settings', function () {
    $this->actingAs(User::factory()->sponsor()->create())
        ->put('/admin/platform-settings', platformRates())
        ->assertForbidden();

    expect(PlatformSetting::current()->investor_rate)->toBe('10.00');
});

test('admins can view platform settings', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/platform-settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/platform-settings')
            ->where('settings.investor_rate', '10.00')
            ->where('settings.sponsor_share', '25.00')
            ->where('settings.investment_lock_days', 90)
            ->where('settings.minimum_investment', 250)
            ->where('settings.borrowing_limit', 100_000));
});

test('admins can update platform settings', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put('/admin/platform-settings', platformRates())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/platform-settings');

    $this->assertDatabaseCount('platform_settings', 1);
    expect(PlatformSetting::current()->only(array_keys(platformRates())))->toBe(platformRates(['minimum_investment' => 50_000, 'borrowing_limit' => 5_000_000]));
});

test('invalid platform settings are rejected', function (array $overrides, string $field, string $message) {
    $this->actingAs(User::factory()->admin()->create())
        ->put('/admin/platform-settings', platformRates($overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(PlatformSetting::current()->investor_rate)->toBe('10.00');
})->with([
    'investor rate above limit' => [['investor_rate' => '11.01'], 'investor_rate', 'The investor rate cannot be higher than its limit.'],
    'borrower rate above limit' => [['borrower_rate' => '22.01'], 'borrower_rate', 'The borrower rate cannot be higher than its limit.'],
    'borrower rate below investor rate' => [['borrower_rate' => '9.49'], 'borrower_rate', 'The borrower rate cannot be lower than the investor rate.'],
    'sponsor share above 100' => [['sponsor_share' => '100.01'], 'sponsor_share', 'The sponsor share field must not be greater than 100.'],
    'negative lock period' => [['investment_lock_days' => -1], 'investment_lock_days', 'The investment lock days field must be at least 0.'],
    'no minimum investment' => [['minimum_investment' => 0], 'minimum_investment', 'The minimum investment field must be at least 1.'],
]);
