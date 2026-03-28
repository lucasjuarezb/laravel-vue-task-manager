<?php

use App\Models\{User, Task, Tag};
use Laravel\Sanctum\Sanctum;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('filtra por status', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Task::factory()->count(2)->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);
    Task::factory()->create([
        'user_id' => $user->id,
        'status' => 'done',
    ]);

    $this->getJson('/api/tasks?status=pending')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filtra por tag_id', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create();
    $otherTag = Tag::factory()->create();
    Sanctum::actingAs($user);

    $matchingTasks = Task::factory()->count(2)->create(['user_id' => $user->id]);
    $otherTask = Task::factory()->create(['user_id' => $user->id]);

    $matchingTasks->each(fn (Task $task) => $task->tags()->sync([$tag->id]));
    $otherTask->tags()->sync([$otherTag->id]);

    $this->getJson("/api/tasks?tag_id={$tag->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filtra por búsqueda en título', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Task::factory()->create([
        'user_id' => $user->id,
        'title' => 'Comprar pan',
    ]);
    Task::factory()->create([
        'user_id' => $user->id,
        'title' => 'Preparar informe',
    ]);

    $this->getJson('/api/tasks?search=Comprar')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Comprar pan');
});

it('filtra tareas que vencen pronto', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Task::factory()->create([
        'user_id' => $user->id,
        'due_date' => now()->addDay(),
    ]);
    Task::factory()->create([
        'user_id' => $user->id,
        'due_date' => now()->addDays(5),
    ]);

    $this->getJson('/api/tasks?due_soon=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
