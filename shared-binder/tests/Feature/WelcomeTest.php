<?php

use Inertia\Testing\AssertableInertia as Assert;

test('shows the landing page to guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('name', 'Shared Binder')
            ->where('auth.user', null));
});
