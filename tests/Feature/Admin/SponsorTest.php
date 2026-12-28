<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('users cannot create sponsors', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/sponsors', [
            'name' => 'New Sponsor',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});

test('admins can create sponsors with a referral code', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/sponsors', [
            'name' => 'New Sponsor',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/sponsors');

    $sponsor = User::firstWhere('email', 'new@example.com');
    expect($sponsor->role)->toBe(UserRole::Sponsor);
    expect($sponsor->referral_code)->toMatch('/^[A-Z0-9]{8}$/');
    expect(Hash::check('password', $sponsor->password))->toBeTrue();
});

test('the sponsor list only contains sponsors and counts their users', function () {
    $sponsor = User::factory()->sponsor()->create();
    User::factory()->count(2)->for($sponsor, 'sponsor')->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/sponsors')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sponsors')
            ->has('sponsors', 1)
            ->where('sponsors.0.id', $sponsor->id)
            ->where('sponsors.0.referred_users_count', 2));
});
