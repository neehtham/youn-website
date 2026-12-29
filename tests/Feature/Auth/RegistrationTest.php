<?php

use App\Models\User;

test('registration requires an authenticated account', function () {
    $this->get('/register')->assertRedirect(route('login'));
    $this->post('/register', ['email' => 'new@example.test'])->assertRedirect(route('login'));
    $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
});

test('a signed-in user can create a regular account', function () {
    $this->actingAs(User::factory()->create());
    $this->get('/register')->assertOk();

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'new@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'is_content_admin' => false]);
});
