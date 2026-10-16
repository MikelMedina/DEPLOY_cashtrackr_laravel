<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the login screen', function() {
    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertStatus(200);

    $response->assertSee('Iniciar Sesión');
    $response->assertSeeInOrder([
        'Iniciar Sesión',
        'Email',
        'Password'
    ]);
});

it('logs in a verified user successfully', function() {
    //Crear Usuario
    User::factory()->create([
        'email' => 'juan@juan.com',
        'password' => bcrypt('123456aA@'),
        'email_verified_at' => now()
    ]);

    //Loguear al usuario
    $response = $this->post(route('login.store'), [
        'email' => 'juan@juan.com',
        'password' => '123456aA@',
    ]);

    $response->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

it('does not log in with invalid credentials', function() {
    User::factory()->create([
        'email' => 'juan@juan.com',
        'password' => bcrypt('123456aA@')
    ]);

    $response = $this->from(route('login'))->post(route('login'), [
        'email' => 'juan@juan.com',
        'password' => 'password123456'
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('error', 'Credenciales Incorrectas');

    $this->assertGuest();
});

it('prevents unverified user from accessing dashboard', function() {
    User::factory()->unverified()->create([
        'email' => 'juan@juan.com',
        'password' => bcrypt('123456aA@')
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'juan@juan.com',
        'password' => '123456aA@'
    ]);

    $response->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();

    $dashboardResponse = $this->get(route('dashboard'));
    $dashboardResponse->assertRedirect(route('verification.notice'));
});

it('does not allow access to dashboard if email is not verified', function() {
    $user = User::factory()->create([
        'email_verified_at' => null
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('verification.notice'));
});

it('allow access to dashboard if email is verified', function() {
    $user = User::factory()->create([
        'email_verified_at' => now()
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
});

it('fails login if user does not exist', function() {
    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'noexiste@dominio.com',
        'password' => '123456aA@'
    ]);

    $response->assertRedirect(route('login'));
    

    $response->assertSessionHasErrors([
        'email' => 'No encontramos una cuenta con ese email'
    ]);
});