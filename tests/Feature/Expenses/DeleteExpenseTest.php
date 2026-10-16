<?php

use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows the expense owner to delete an expense', function () {
    $user = User::factory()->create();

    $budget = Budget::factory()->for($user)->create([
        'type' => 'general',
    ]);

    $expense = Expense::factory()->for($budget)->create([
        'name' => 'Supermercado',
    ]);

    $response = $this->actingAs($user)->delete(route('expenses.destroy', [$budget, $expense]));

    $response->assertRedirect(route('budgets.show', $budget));

    $this->assertSoftDeleted('expenses', [
        'id' => $expense->id
    ]);


});

it('does not allow guests to delete expenses', function () {
    $user = User::factory()->create();

    $budget = Budget::factory()->for($user)->create([
        'type' => 'general',
    ]);

    $expense = Expense::factory()->for($budget)->create();

    $response = $this->delete(route('expenses.destroy', [$budget, $expense]));

    $response->assertRedirect(route('login'));

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id
    ]);

});

it('does not allow unverified users to delete expenses', function () {
    $user = User::factory()->unverified()->create();

    $budget = Budget::factory()->for($user)->create([
        'type' => 'general',
    ]);

    $expense = Expense::factory()->for($budget)->create();

    $response = $this->actingAs($user)->delete(route('expenses.destroy', [$budget, $expense]));

    $response->assertRedirect(route('verification.notice'));

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id
    ]);
});

it('does not allow other users to delete expenses they do not own', function () {
    $owner = User::factory()->create();

    $otherUser = User::factory()->create();

    $budget = Budget::factory()->for($owner)->create([
        'type' => 'general',
    ]);

    $expense = Expense::factory()->for($budget)->create([
        'name' => 'Supermercado',
    ]);

    $response = $this->actingAs($otherUser)->delete(route('expenses.destroy', [$budget, $expense]));

    $response->assertForbidden();

    $this->assertDatabaseHas('expenses', [
        'id' => $expense->id
    ]); 
});