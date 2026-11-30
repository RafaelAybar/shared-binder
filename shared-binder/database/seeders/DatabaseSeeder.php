<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'nombre' => 'Test',
            'apellidos' => 'User',
            'nombre_usuario' => 'test',
            'email' => 'test@example.com',
        ]);
    }
}
