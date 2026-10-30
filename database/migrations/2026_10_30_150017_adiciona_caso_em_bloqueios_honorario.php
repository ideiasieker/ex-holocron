<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A retenção vale só para os honorários do processo ou caso com tarefa ou
 * prazo em atraso (D46). Tarefa de caso guarda o caso no bloqueio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bloqueios_honorario', function (Blueprint $table) {
            $table->foreignId('caso_id')->nullable()->after('processo_id')->constrained('casos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bloqueios_honorario', function (Blueprint $table) {
            $table->dropConstrainedForeignId('caso_id');
        });
    }
};
