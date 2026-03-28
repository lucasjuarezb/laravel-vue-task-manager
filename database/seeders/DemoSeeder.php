<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Usuario Demo',
                'password' => Hash::make('password123'),
            ],
        );

        $tags = Tag::query()->get()->keyBy('name');

        if ($user->tasks()->exists()) {
            return;
        }

        $tasks = collect([
            [
                'title' => 'Preparar el sprint semanal',
                'description' => 'Revisar prioridades, bloqueos y entregables del equipo.',
                'status' => 'in_progress',
                'due_date' => now()->addHours(18),
                'tags' => ['trabajo', 'urgente'],
            ],
            [
                'title' => 'Comprar billetes para el viaje',
                'description' => 'Comparar precios y cerrar trayectos antes del viernes.',
                'status' => 'pending',
                'due_date' => now()->addDays(3),
                'tags' => ['personal'],
            ],
            [
                'title' => 'Leer documentación de Vue',
                'description' => 'Terminar el bloque de estado reactivo y composición.',
                'status' => 'done',
                'due_date' => now()->subDay(),
                'tags' => ['aprendizaje'],
            ],
            [
                'title' => 'Apuntar ideas para la nueva landing',
                'description' => 'Tono, estructura y mensajes principales de producto.',
                'status' => 'pending',
                'due_date' => now()->addWeek(),
                'tags' => ['ideas'],
            ],
        ])->map(function (array $definition) use ($user, $tags): Task {
            $task = $user->tasks()->create([
                'title' => $definition['title'],
                'description' => $definition['description'],
                'status' => $definition['status'],
                'due_date' => $definition['due_date'],
            ]);

            $task->tags()->sync(
                collect($definition['tags'])
                    ->map(fn (string $name) => $tags[$name]?->id)
                    ->filter()
                    ->values()
                    ->all(),
            );

            return $task;
        });

        $trashedTask = $user->tasks()->create([
            'title' => 'Borrador antiguo',
            'description' => 'Tarea de ejemplo en papelera.',
            'status' => 'pending',
            'due_date' => now()->addDays(2),
        ]);

        $trashedTask->tags()->sync([$tags['ideas']->id]);
        $trashedTask->delete();
    }
}
