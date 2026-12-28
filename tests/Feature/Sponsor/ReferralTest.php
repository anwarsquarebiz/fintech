<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('users cannot view the referrals page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/sponsor/referrals')
        ->assertForbidden();
});

test('sponsors only see their own referred users', function () {
    $sponsor = User::factory()->sponsor()->create();
    $referredUser = User::factory()->for($sponsor, 'sponsor')->create();
    User::factory()->for(User::factory()->sponsor(), 'sponsor')->create();

    $this->actingAs($sponsor)
        ->get('/sponsor/referrals')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sponsor/referrals')
            ->where('referralUrl', url('/register?ref='.$sponsor->referral_code))
            ->has('referredUsers', 1)
            ->where('referredUsers.0.id', $referredUser->id)
            ->missing('referredUsers.0.email'));
});
