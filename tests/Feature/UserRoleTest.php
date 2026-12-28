<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('registration always assigns the user role', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'referral_code' => User::factory()->sponsor()->create()->referral_code,
        'role' => 'admin',
    ]);

    expect(User::firstWhere('email', 'test@example.com')->role)->toBe(UserRole::User);
});

test('users cannot change their own role through the profile form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/settings/profile', [
        'name' => 'New Name',
        'email' => $user->email,
        'role' => 'admin',
    ])->assertSessionHasNoErrors();

    expect($user->refresh())
        ->name->toBe('New Name')
        ->role->toBe(UserRole::User);
});

test('role middleware only allows the listed roles', function (UserRole $role, int $status) {
    Route::middleware(['web', 'auth', 'role:admin,sponsor'])->get('/role-test', fn () => 'ok');

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get('/role-test')
        ->assertStatus($status);
})->with([
    'admin' => [UserRole::Admin, 200],
    'sponsor' => [UserRole::Sponsor, 200],
    'user' => [UserRole::User, 403],
]);

test('role middleware rejects guests', function () {
    Route::middleware(['web', 'role:admin'])->get('/role-test', fn () => 'ok');

    $this->get('/role-test')->assertForbidden();
});
