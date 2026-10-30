<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Sem WithoutModelEvents: os eventos geram o codigo_publico e a auditoria.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissoesPerfilSeeder::class,
            QualificacoesSeeder::class,
            AreasSeeder::class,
            AdministradorSeeder::class,
        ]);
    }
}
