<?php

use App\Models\{User, Task, Tag};
use Laravel\Sanctum\Sanctum;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('no puede ver la tarea de otro usuario', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/tasks/{$task->id}")
        ->assertForbidden();
});

it('no puede editar la tarea de otro usuario', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    Sanctum::actingAs($user);

    $this->putJson("/api/tasks/{$task->id}", [
        'status' => 'done',
    ])->assertForbidden();
});

it('no puede eliminar la tarea de otro usuario', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/tasks/{$task->id}")
        ->assertForbidden();
});

it('no puede restaurar la tarea de otro usuario', function () {
    $user = User::factory()->create();
    $task = Task::factory()->trashed()->create();

    Sanctum::actingAs($user);

    $this->postJson("/api/tasks/{$task->id}/restore")
        ->assertForbidden();
});
