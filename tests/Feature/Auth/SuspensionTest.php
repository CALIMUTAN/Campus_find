<?php

use App\Models\User;

test('a suspended user cannot log in', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('suspended');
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

test('a user suspended during their session is signed out on the next request', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $user->forceFill(['suspended_at' => now()])->save();

    $response = $this->get('/dashboard');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('a suspended user cannot open the report form', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $response = $this->actingAs($user)->get('/report/lost');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('a suspended user cannot submit a claim', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $response = $this->actingAs($user)->get('/claims');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});
