<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Inertia\Testing\AssertableInertia as Assert;

test('shows each auth page', function (string $route, array $parameters, string $component) {
    $this->get(route($route, $parameters))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'log in' => ['login', [], 'auth/Login'],
    'register' => ['register', [], 'auth/Register'],
    'forgot password' => ['password.request', [], 'auth/ForgotPassword'],
    'reset password' => ['password.reset', ['token' => 'abc', 'email' => 'ana@example.com'], 'auth/ResetPassword'],
]);

test('asks logged-in users to confirm their password', function () {
    $this->actingAs(User::factory()->make())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/ConfirmPassword'));
});

// Con el formulario vacío, la validación falla antes de consultar la base de datos.
test('limits each account form to ten sends a minute from one IP', function (string $route) {
    $this->freezeTime();

    foreach (range(1, 10) as $attempt) {
        $this->post(route($route))->assertSessionHasErrors('email');
    }

    $this->post(route($route))
        ->assertSessionHasErrors(['email' => 'Demasiados intentos. Vuelve a intentarlo en 60 segundos.']);
})->with(['register.store', 'password.email', 'password.update']);

test('gives the reset page the token and the email from the link', function () {
    $this->get(route('password.reset', ['token' => 'abc', 'email' => 'ana@example.com']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('token', 'abc')
            ->where('email', 'ana@example.com'));
});

test('sends the emails in Spanish', function () {
    $user = User::factory()->make(['id' => 1]);

    expect((new VerifyEmail)->toMail($user)->subject)->toBe('Confirma tu correo')
        ->and((new ResetPassword('abc'))->toMail($user)->subject)->toBe('Cambia tu contraseña');
});
