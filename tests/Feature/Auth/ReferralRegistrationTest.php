<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function registrationDetails(?string $referralCode): array
{
    return [
        'name' => 'Referred User',
        'email' => 'referred@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'referral_code' => $referralCode,
    ];
}

test('the referral link prefills the referral code', function () {
    $this->get('/register?ref=ABCD1234')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('referralCode', 'ABCD1234'));
});

test('registering with a referral code links the user to the sponsor', function () {
    $sponsor = User::factory()->sponsor()->create();

    $this->post('/register', registrationDetails(strtolower($sponsor->referral_code)))
        ->assertSessionHasNoErrors();

    expect(User::firstWhere('email', 'referred@example.com')->sponsor_id)->toBe($sponsor->id);
});

test('a referral code is required to register', function () {
    $this->post('/register', registrationDetails(''))
        ->assertSessionHasErrors(['referral_code' => 'Enter your referral code.']);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('an unknown referral code is rejected', function () {
    $this->post('/register', registrationDetails('UNKNOWN1'))
        ->assertSessionHasErrors(['referral_code' => 'This referral code is not valid.']);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});
