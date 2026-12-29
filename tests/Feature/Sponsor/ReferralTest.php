<?php

use App\Models\User;
use App\Services\InvestmentService;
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

test('sponsors see what each of their users has invested', function () {
    $sponsor = User::factory()->sponsor()->create();
    $investor = User::factory()->for($sponsor, 'sponsor')->create();
    $newUser = User::factory()->for($sponsor, 'sponsor')->create();
    app(InvestmentService::class)->open($investor, 400_000);
    app(InvestmentService::class)->open($investor, 100_000);
    app(InvestmentService::class)->open($sponsor, 900_000);

    $this->actingAs($sponsor)
        ->get('/sponsor/referrals')
        ->assertInertia(fn (Assert $page) => $page
            ->has('referredUsers', 2)
            ->where('referredUsers.0.id', $newUser->id)
            ->where('referredUsers.0.invested', 0)
            ->where('referredUsers.1.id', $investor->id)
            ->where('referredUsers.1.invested', 500_000));
});

test('sponsors can open the investment history of their own user', function () {
    $sponsor = User::factory()->sponsor()->create();
    $investor = User::factory()->for($sponsor, 'sponsor')->create();
    $first = app(InvestmentService::class)->open($investor, 400_000);
    $second = app(InvestmentService::class)->open($investor, 100_000, 'PRIVATE-REFERENCE');

    $this->actingAs($sponsor)
        ->get("/sponsor/referrals/{$investor->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sponsor/referral')
            ->where('referredUser.name', $investor->name)
            ->missing('referredUser.email')
            ->has('investments', 2)
            ->where('investments.0', [
                'id' => $second->id,
                'amount' => 100_000,
                'principal' => 100_000,
                'commission_paid' => 0,
                'started_on' => today()->toDateString(),
            ])
            ->where('investments.1.id', $first->id));
});

test('sponsors cannot open the history of anyone else', function () {
    $sponsor = User::factory()->sponsor()->create();
    $otherSponsorsUser = User::factory()->for(User::factory()->sponsor(), 'sponsor')->create();
    $userWithoutSponsor = User::factory()->create();

    $this->actingAs($sponsor);

    $this->get("/sponsor/referrals/{$otherSponsorsUser->id}")->assertNotFound();
    $this->get("/sponsor/referrals/{$userWithoutSponsor->id}")->assertNotFound();
    $this->actingAs($userWithoutSponsor)->get("/sponsor/referrals/{$userWithoutSponsor->id}")->assertForbidden();
});
