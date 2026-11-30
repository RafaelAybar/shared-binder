<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function verificationUrl(User $user, ?string $hash = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => $hash ?? sha1($user->email),
    ]);
}

test('asks unverified users to confirm their email', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('verification.notice'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/VerifyEmail'));
});

test('sends verified users on to the catalog', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('verification.notice'))
        ->assertRedirect(route('cards.index'));
});

test('the link in the email confirms it', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(verificationUrl($user))
        ->assertRedirect(route('cards.index', ['verified' => 1]));

    expect($user->fresh()?->hasVerifiedEmail())->toBeTrue();
});

test('a link for another email does not confirm it', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(verificationUrl($user, sha1('otro@example.com')))
        ->assertForbidden();

    expect($user->fresh()?->hasVerifiedEmail())->toBeFalse();
});

test('an expired link leads to the page that asks for a new one', function () {
    $user = User::factory()->unverified()->create();
    $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)
        ->get($expired)
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-invalid');

    expect($user->fresh()?->hasVerifiedEmail())->toBeFalse();
});

test('users can ask for a new link', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($user, VerifyEmail::class);
});
