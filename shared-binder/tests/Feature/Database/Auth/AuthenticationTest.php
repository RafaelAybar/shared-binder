<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('users can log in', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('cards.index'));

    $this->assertAuthenticatedAs($user);
});

test('the email does not depend on case', function () {
    $user = User::factory()->create(['email' => 'Ana@Example.com']);

    $this->post(route('login.store'), ['email' => 'ana@example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('users cannot log in with a wrong password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    $this->assertGuest();
});

test('after five wrong passwords it asks to wait, in Spanish', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Demasiados intentos. Vuelve a intentarlo en 60 segundos.']);

    $this->assertGuest();
});

test('logging in well does not count towards the limit', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->post(route('logout'));
    }

    $this->assertGuest();
});

test('users can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('pages get only some fields of the user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.user', 5)
            ->where('auth.user.nombre_usuario', $user->nombre_usuario)
            ->missing('auth.user.password')
            ->missing('auth.user.es_administrador'));
});

test('logged-in users go from the auth pages to the catalog', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('cards.index'));
});
