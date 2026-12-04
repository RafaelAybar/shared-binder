<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

const REGISTRATION_FORM = [
    'nombre' => 'Ana',
    'apellidos' => 'García López',
    'nombre_usuario' => 'ana_g',
    'email' => 'ana@example.com',
    'password' => 'password',
    'password_confirmation' => 'password',
];

test('new users can register', function () {
    Notification::fake();

    $this->post(route('register.store'), REGISTRATION_FORM)
        ->assertRedirect(route('verification.notice'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->only(['nombre', 'apellidos', 'nombre_usuario', 'email']))
        ->toBe(['nombre' => 'Ana', 'apellidos' => 'García López', 'nombre_usuario' => 'ana_g', 'email' => 'ana@example.com'])
        ->and($user->es_administrador)->toBeFalse()
        ->and($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the name and surnames are stored encrypted', function () {
    $this->post(route('register.store'), REGISTRATION_FORM);

    $row = DB::table('usuarios')->sole();
    expect(Crypt::decryptString($row->nombre))->toBe('Ana')
        ->and(Crypt::decryptString($row->apellidos))->toBe('García López');
});

test('the password is hashed with Argon2id', function () {
    $this->post(route('register.store'), REGISTRATION_FORM);

    expect(password_get_info(User::sole()->password)['algoName'])->toBe('argon2id');
});

// El correo guardado lleva mayúsculas porque Fortify pasa a minúsculas el que se envía: al
// revés, coincidirían byte a byte y la prueba pasaría también sin la colación.
test('the username and the email cannot repeat changing the case', function (string $field, string $taken, string $value, string $message) {
    User::factory()->create([$field => $taken]);

    $this->post(route('register.store'), [...REGISTRATION_FORM, $field => $value])
        ->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
})->with([
    'username' => ['nombre_usuario', 'ana_g', 'ANA_G', 'Ese nombre de usuario ya está en uso.'],
    'email' => ['email', 'ANA@example.com', 'ana@example.com', 'Ese correo ya está en uso.'],
]);

test('a username with an accent is a different one', function () {
    User::factory()->create(['nombre_usuario' => 'jose']);

    $this->post(route('register.store'), [...REGISTRATION_FORM, 'nombre_usuario' => 'josé']);

    $this->assertAuthenticated();
});

test('an accent written as a separate mark is stored as one letter', function () {
    $this->post(route('register.store'), [...REGISTRATION_FORM, 'nombre_usuario' => "jose\u{301}"]);

    expect(User::sole()->nombre_usuario)->toBe('josé');
});

test('rejects usernames that are not valid', function (string $username) {
    $this->post(route('register.store'), [...REGISTRATION_FORM, 'nombre_usuario' => $username])
        ->assertSessionHasErrors('nombre_usuario');

    $this->assertGuest();
})->with([
    'with a space' => ['ana g'],
    'with an @' => ['@ana'],
    'with a Cyrillic а' => ["\u{430}na"],
    'with a Greek ο' => ["c\u{3BF}sta"],
    'too short' => ['an'],
    'too long' => [str_repeat('a', 31)],
]);

test('a registration that loses the race for a username gets the usual error', function () {
    // Otro registro con el mismo nombre entra entre la validación y el INSERT.
    User::creating(fn () => DB::table('usuarios')->insert([
        'nombre' => 'Ana',
        'apellidos' => 'Gómez',
        'nombre_usuario' => 'ANA_G',
        'email' => 'otra@example.com',
        'password' => 'x',
    ]));

    $this->post(route('register.store'), REGISTRATION_FORM)
        ->assertSessionHasErrors(['nombre_usuario' => 'Ese nombre de usuario ya está en uso.']);

    $this->assertGuest();
});

test('every field is required', function (string $field) {
    $this->post(route('register.store'), [...REGISTRATION_FORM, $field => ''])
        ->assertSessionHasErrors($field);
})->with(['nombre', 'apellidos', 'nombre_usuario', 'email', 'password']);
