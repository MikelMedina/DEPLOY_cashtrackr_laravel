<?php

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('shows the registration screen', function () {
    $response = $this->get(route('register'));

    $response->assertOk();

    $response->assertStatus(200);
    $response->assertSee('Crear Cuenta');
    $response->assertSee('Registrarme');

    $response->assertSeeInOrder([
        'Crear Cuenta',
        'Registrarme',
    ]);
});

it('registers a new user as unverified and dispatches the registered event',  function() {
    
    Event::fake();

    $response = $this->post( route('register.store'), [
        'name' => 'Juan Pérez',
        'email' => 'juan@juan.com',
        'password' => '123456aA@',
        'password_confirmation' => '123456aA@'
    ]);

    $response->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'juan@juan.com')->first();

    expect($user)->not->toBeNull();
    expect($user->name)->toBe('Juan Pérez');
    expect($user->email)->toBe('juan@juan.com');
    expect($user->hasVerifiedEmail())->toBeFalse();

    Event::assertDispatched(Registered::class);
});

it('should validate required fields when the request body is empty', function() {
    $response = $this->post(route('register.store'), []);

    $response->assertSessionHasErrors([
        'name',
        'email',
        'password'
    ]);

    $response->assertSessionHasErrors([
        'name' => 'El nombre es obligatorio',
        'email' => 'El email es obligatorio',
        'password' => 'La contraseña es obligatoria',
    ]);
});

it('prevets duplicate email addresses', function() {
    User::factory()->create([
        'email' => 'juan@juan.com'
    ]);

    $response = $this->post(route('register.store'), [
        'name' => 'Juan Pérez',
        'email' => 'juan@juan.com',
        'password' => '123456aA@',
        'password_confirmation' => '123456aA@'
    ]);

    $response->assertRedirect();

    $response->assertSessionHasErrors([
        'email' => 'Este correo ya está registrado'
    ]);

});

it('sends the verification email notification after registration', function() {
    Notification::fake();

    $response = $this->post( route('register.store'), [
        'name' => 'Juan Pérez',
        'email' => 'juan@juan.com',
        'password' => '123456aA@',
        'password_confirmation' => '123456aA@'
    ]);

    $user = User::where('email', 'juan@juan.com')->first();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('verify the user email from a signed verification link', function() {

    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    $response->assertRedirect(route('dashboard'));

    expect($user->hasVerifiedEmail())->toBeTrue();
});

it('does not allow an unverified user to acces the dashboard', function() {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('verification.notice'));
});

it('allows a verified user to acces the dashboard', function() {
    $user = User::factory()->create([
        'email_verified_at' => now()
    ]);
    
    $response = $this->actingAS($user)->get(route('dashboard'));

    $response->assertOk();
});