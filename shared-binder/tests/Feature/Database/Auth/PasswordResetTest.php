<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('users can ask for a reset link', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', 'Te hemos enviado por correo un enlace para cambiar la contraseña.');

    Notification::assertSentTo($user, ResetPassword::class);
});

test('answers the same for an email without an account', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'nadie@example.com'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Te hemos enviado por correo un enlace para cambiar la contraseña.');

    Notification::assertNothingSent();
});

test('answers the same when the link was asked for less than a minute ago', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email]);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Te hemos enviado por correo un enlace para cambiar la contraseña.');

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

test('users can choose a new password with the link', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'nueva-contraseña',
            'password_confirmation' => 'nueva-contraseña',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Tu contraseña se ha cambiado. Ya puedes iniciar sesión con ella.');

        return true;
    });

    expect(Hash::check('nueva-contraseña', $user->fresh()?->password ?? ''))->toBeTrue();
});

test('a wrong token does not change the password', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'wrong-token',
        'email' => $user->email,
        'password' => 'nueva-contraseña',
        'password_confirmation' => 'nueva-contraseña',
    ])->assertSessionHasErrors(['email' => 'El enlace para cambiar la contraseña no es válido o ha caducado.']);

    expect(Hash::check('password', $user->fresh()?->password ?? ''))->toBeTrue();
});

test('an email without an account gets the same error as a wrong token', function () {
    $this->post(route('password.update'), [
        'token' => 'wrong-token',
        'email' => 'nadie@example.com',
        'password' => 'nueva-contraseña',
        'password_confirmation' => 'nueva-contraseña',
    ])->assertSessionHasErrors(['email' => 'El enlace para cambiar la contraseña no es válido o ha caducado.']);
});
