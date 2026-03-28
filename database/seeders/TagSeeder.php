<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        collect([
            ['name' => 'trabajo', 'color' => '#3b82f6'],
            ['name' => 'personal', 'color' => '#10b981'],
            ['name' => 'urgente', 'color' => '#ef4444'],
            ['name' => 'ideas', 'color' => '#f59e0b'],
            ['name' => 'aprendizaje', 'color' => '#8b5cf6'],
        ])->each(static fn (array $tag): Tag => Tag::query()->updateOrCreate(['name' => $tag['name']], $tag));
    }
}
