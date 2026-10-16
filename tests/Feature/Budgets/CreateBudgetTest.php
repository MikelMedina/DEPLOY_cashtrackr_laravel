<?php

use App\Models\Budget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('validates required fields when creating a budget', function() {
    $user = User::factory()->create([
        'email_verified_at' => now()
    ]);

    $response = $this->actingAs($user)->from(route('budgets.create'))->post(route('budgets.store'), [
        'name' => '',
        'amount' => '',
        'type' => '',
    ]);

    $response->assertRedirect(route('budgets.create'));

    $response->assertSessionHasErrors([
        'name',
        'amount',
        'type'
    ]);
});

it('does not allow guest to create budget', function() {
    $response = $this->post(route('budgets.store'), [
        'name' => 'Boda',
        'amount' => 1000,
        'type' => 'goal'
    ]);

    $response->assertRedirect(route('login'));
});

it('assigns the created budget to the authenticated user', function() {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)->post(route('budgets.store'), [
        'name' => 'Viaje a Las Vegas',
        'amount' => 1000,
        'type' => 'goal'
    ]);

    $this->assertDatabaseHas('budgets', [
        'name' => 'Viaje a Las Vegas',
        'amount' => 1000,
        'type' => 'goal',
        'user_id' => $user->id
    ]);

    $budget = Budget::first();

    expect($budget->user_id)->toBe($user->id);
});

it('creates a budget and redirects with success message', function() {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)->post(route('budgets.store'), [
        'name' => 'Viaje a Las Vegas',
        'amount' => 10000,
        'type' => 'goal'
    ]);

    $budget = Budget::first();

    $response->assertRedirect(route('budgets.show', $budget ));
    $response->assertSessionHas('success', 'Presupuesto creado correctamente');
});

it('casts amount to a numeric type', function() {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)->post(route('budgets.store'), [
        'name' => 'Viaje a Las Vegas',
        'amount' => '1000.50',
        'type' => 'goal'
    ]);

    $budget = Budget::first();

    expect($budget->amount)->toBeFloat()
        ->and($budget->amount)->toBe(1000.5);
});

it('does not allow unverified users to create budgets', function() {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->post(route('budgets.store'), [
        'name' => 'Viaje a Las Vegas',
        'amount' => 1000,
        'type' => 'goal'
    ]);

    $response->assertRedirect(route('verification.notice'));
});

it('validates amount must be greater than zero', function() {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)->from(route('budgets.create'))->post(route('budgets.store'), [
        'name' => '',
        'amount' => -10,
        'type' => 'general'
    ]);

    $response->assertRedirect(route('budgets.create'));

    $response->assertSessionHasErrors([ 'amount' ]);
});

it('validate type must be valid', function() {
    $user = User::factory()->create([
        'email_verified_at' => now()
    ]);

    $response = $this->actingAs($user)->from(route('budgets.create'))->post(route('budgets.store'), [
        'name' => 'Boda',
        'amount' => 1000,
        'type' => 'not_valid'
    ]); 

    $response->assertRedirect(route('budgets.create'));

    $response->assertSessionHasErrors(['type']);

});

it('accept valid budget types', function() {
    $user = User::factory()->create([
        'email_verified_at' => now()
    ]);

    $response = $this->actingAs($user)->from(route('budgets.create'))->post(route('budgets.store'), [
        'name' => 'Boda',
        'amount' => 1000,
        'type' => 'general'
    ]); 

    $response->assertSessionDoesntHaveErrors();

    $this->assertDatabaseHas('budgets', [ 'type' => 'general' ]);
});
