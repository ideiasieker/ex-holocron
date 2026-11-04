<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Situações da tarefa passam a ser Pendente, Feita e Concluída (Atrasada é calculada pela data).
     *
     * 1. Tarefas "em andamento" voltam a pendente.
     * 2. Tarefas canceladas: a migração para, sem alterar nada, se houver alguma. O destino delas
     *    precisa ser decidido antes (não há conversão automática).
     *
     * Não gera lançamento nem honorário: usa só o update, sem passar pelo serviço de tarefas.
     * Não é reversível: não há como saber quais pendentes estavam em andamento.
     */
    public function up(): void
    {
        if (DB::table('tarefas')->where('situacao', 'cancelada')->exists()) {
            throw new RuntimeException('Há tarefas canceladas. Defina o destino delas antes de rodar esta migração.');
        }

        DB::table('tarefas')->where('situacao', 'em_andamento')->update(['situacao' => 'pendente']);
    }

    public function down(): void
    {
        // Irreversível: as tarefas que estavam em andamento agora são pendentes.
    }
};
