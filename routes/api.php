<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/tasks/trashed', [TaskController::class, 'trashed']);
    Route::post('/tasks/{task}/restore', [TaskController::class, 'restore'])->withTrashed();
    Route::apiResource('tasks', TaskController::class);

    Route::apiResource('tags', TagController::class)->only(['index', 'store']);
});
