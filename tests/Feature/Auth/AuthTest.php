<?php

use App\Models\{User, Task, Tag};
use Laravel\Sanctum\PersonalAccessToken;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('registra un usuario y devuelve token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response
        ->assertCreated()
        ->assertJsonStructure(['token', 'user']);
});

it('hace login y devuelve token', function () {
    $user = User::factory()->create([
        'password' => 'password123',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['token', 'user']);
});

it('rechaza login con credenciales incorrectas', function () {
    $user = User::factory()->create([
        'password' => 'password123',
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'incorrecta123',
    ])->assertUnauthorized();
});

it('hace logout correctamente', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api-token');
    $tokenModel = PersonalAccessToken::query()->firstOrFail();

    $this->withToken($token->plainTextToken)
        ->postJson('/api/logout')
        ->assertOk();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $tokenModel->id,
    ]);
});
