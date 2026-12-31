<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
    ]);
});

test('unknown email and wrong password return the same error message', function () {
    $user = User::factory()->create();
    $expectedError = 'Email atau password yang Anda masukkan tidak sesuai.';

    $unknownEmailResponse = $this->post(route('login.store'), [
        'email' => 'tidak-terdaftar@example.com',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $unknownEmailResponse->assertSessionHasErrors([
        'email' => $expectedError,
    ]);

    $wrongPasswordResponse = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $wrongPasswordResponse->assertSessionHasErrors([
        'email' => $expectedError,
    ]);
});

test('inactive user status is only revealed after password matches', function () {
    $user = User::factory()->create(['is_active' => false]);

    $wrongPasswordResponse = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $wrongPasswordResponse->assertSessionHasErrors([
        'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
    ]);

    $validPasswordResponse = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $validPasswordResponse->assertSessionHasErrors([
        'email' => 'Akun Anda sedang dinonaktifkan. Hubungi System Admin.',
    ]);
});

test('login validates empty email and password fields', function () {
    $response = $this->post(route('login.store'), [
        'email' => '',
        'password' => '',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['email', 'password']);
});

test('login rejects invalid email format', function () {
    $response = $this->post(route('login.store'), [
        'email' => 'bukan-email-valid',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'email' => 'Format alamat email tidak valid.',
    ]);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('rate limit cannot be bypassed with whitespace or uppercase email', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [strtolower($user->email), '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => '  '.strtoupper($user->email).'  ',
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});