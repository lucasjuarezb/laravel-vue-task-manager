<?php

use App\Models\{User, Task, Tag};
use Laravel\Sanctum\Sanctum;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('lista las tareas del usuario autenticado', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Task::factory()->count(3)->create(['user_id' => $user->id]);
    Task::factory()->count(2)->create();

    $this->getJson('/api/tasks')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('crea una tarea con etiquetas', function () {
    $user = User::factory()->create();
    $tags = Tag::factory()->count(2)->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/tasks', [
        'title' => 'Preparar demo',
        'due_date' => now()->addDay()->toIso8601String(),
        'tag_ids' => $tags->modelKeys(),
    ]);

    $response
        ->assertCreated()
        ->assertJsonCount(2, 'data.tags');

    $this->assertDatabaseHas('tasks', [
        'title' => 'Preparar demo',
        'user_id' => $user->id,
    ]);
});

it('actualiza el status de una tarea', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);

    Sanctum::actingAs($user);

    $this->putJson("/api/tasks/{$task->id}", [
        'status' => 'done',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'done');
});

it('mueve una tarea a la papelera', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->deleteJson("/api/tasks/{$task->id}")
        ->assertOk();

    $this->assertSoftDeleted('tasks', [
        'id' => $task->id,
    ]);
});

it('restaura una tarea de la papelera', function () {
    $user = User::factory()->create();
    $task = Task::factory()->trashed()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->postJson("/api/tasks/{$task->id}/restore")
        ->assertOk();

    $this->assertNotSoftDeleted('tasks', [
        'id' => $task->id,
    ]);
});

it('lista la papelera del usuario', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Task::factory()->count(2)->trashed()->create(['user_id' => $user->id]);
    Task::factory()->create(['user_id' => $user->id]);

    $this->getJson('/api/tasks/trashed')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
