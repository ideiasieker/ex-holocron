<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove atendimentos.processo_id. O vínculo passa a ser processos.atendimento_id.
     * Antes, copia qualquer vínculo que ainda exista só no lado antigo.
     */
    public function up(): void
    {
        DB::statement('UPDATE processos SET atendimento_id = (SELECT a.id FROM atendimentos a WHERE a.processo_id = processos.id) WHERE atendimento_id IS NULL AND id IN (SELECT processo_id FROM atendimentos WHERE processo_id IS NOT NULL)');

        Schema::table('atendimentos', function (Blueprint $table): void {
            $table->dropForeign(['processo_id']);
            $table->dropUnique(['processo_id']);
            $table->dropColumn('processo_id');
        });
    }

    public function down(): void
    {
        Schema::table('atendimentos', function (Blueprint $table): void {
            $table->foreignId('processo_id')->nullable()->unique()->after('area_id')->constrained('processos')->nullOnDelete();
        });

        DB::statement('UPDATE atendimentos SET processo_id = (SELECT p.id FROM processos p WHERE p.atendimento_id = atendimentos.id)');
    }
};
