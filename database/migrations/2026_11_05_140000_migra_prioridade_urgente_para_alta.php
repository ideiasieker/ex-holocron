<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A prioridade "Urgente" foi removida: as tarefas que a tinham passam para "Alta".
     */
    public function up(): void
    {
        DB::table('tarefas')->where('prioridade', 'urgente')->update(['prioridade' => 'alta']);
    }

    /**
     * Não é possível saber quais tarefas eram urgentes antes; a migração não é desfeita.
     */
    public function down(): void
    {
        //
    }
};
