<?php

use App\Models\User;

test('a suspended user is sent to the suspension page instead of the dashboard', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('suspended.show'));
});

test('a suspended user can still sign in but cannot reach the dashboard', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();

    $this->get('/dashboard')->assertRedirect(route('suspended.show'));
});

test('an active user can still log in', function () {
    $user = User::factory()->create(['suspended_at' => null]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('a suspended user cannot open the report form', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->actingAs($user)->get('/report/lost')->assertRedirect(route('suspended.show'));
});

test('a suspended user cannot submit a claim', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->actingAs($user)->get('/claims')->assertRedirect(route('suspended.show'));
});

test('an active user visiting the suspension page is sent back to the dashboard', function () {
    $user = User::factory()->create(['suspended_at' => null]);

    $this->actingAs($user)->get('/suspended')->assertRedirect(route('dashboard'));
});