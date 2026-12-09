<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dados de base: seguros para qualquer ambiente.
        $this->call([
            CategoriaSeeder::class,
            LocalSeeder::class,
        ]);

        // Usuários de teste (senha "password") e dados de exemplo: nunca em produção.
        if (app()->environment('production')) {
            return;
        }

        $this->call([
            UserSeeder::class,
            ItemSeeder::class,
            RelatoSeeder::class,
        ]);
    }
}
