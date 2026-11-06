<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Um atendimento pode gerar vários casos ou processos: o vínculo passa a ficar no processo.
 * A coluna atendimentos.processo_id continua existindo e sai numa publicação seguinte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processos', function (Blueprint $table) {
            $table->foreignId('atendimento_id')->nullable()->after('criado_por')->constrained('atendimentos')->nullOnDelete();
        });

        DB::statement('UPDATE processos SET atendimento_id = (SELECT a.id FROM atendimentos a WHERE a.processo_id = processos.id)');
    }

    public function down(): void
    {
        Schema::table('processos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('atendimento_id');
        });
    }
};
