<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Atendimento passa a acessar, criar e editar no Financeiro (D35 revista,
 * alinhada à D-113 do núcleo). Excluir continua só com Administrador e
 * Advogado Principal. Só muda linhas que ainda não foram liberadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissoes_perfil')) {
            return;
        }

        DB::table('permissoes_perfil')
            ->where('perfil', 'atendimento')
            ->where('modulo', 'financeiro')
            ->whereIn('acao', ['acessar', 'criar', 'editar'])
            ->where('permitido', false)
            ->update(['permitido' => true, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('permissoes_perfil')
            ->where('perfil', 'atendimento')
            ->where('modulo', 'financeiro')
            ->whereIn('acao', ['acessar', 'criar', 'editar'])
            ->update(['permitido' => false, 'updated_at' => now()]);
    }
};
