<?php

use App\Models\{User, Task, Tag};
use Laravel\Sanctum\Sanctum;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('lista todas las etiquetas', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Tag::factory()->count(3)->create();

    $this->getJson('/api/tags')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name', 'color']]]);
});

it('crea una etiqueta', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/tags', [
        'name' => 'backend',
        'color' => '#112233',
    ])
        ->assertCreated();

    $this->assertDatabaseHas('tags', [
        'name' => 'backend',
        'color' => '#112233',
    ]);
});

it('no crea una etiqueta con nombre duplicado', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Tag::factory()->create([
        'name' => 'backend',
    ]);

    $this->postJson('/api/tags', [
        'name' => 'backend',
        'color' => '#112233',
    ])->assertUnprocessable();
});
