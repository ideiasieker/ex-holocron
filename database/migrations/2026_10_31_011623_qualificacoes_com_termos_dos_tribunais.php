<?php

use Database\Seeders\QualificacoesSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Inclui na lista de qualificações os termos usados pelos tribunais, cada um
 * com o seu polo (decisão do administrador em 30/10/2026, item 25 das
 * divergências da Fase 3). Só cria as que faltam; não mexe nas existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new QualificacoesSeeder)->run();
    }

    public function down(): void
    {
        // Os termos podem já estar em uso nos vínculos: não são apagados.
    }
};
