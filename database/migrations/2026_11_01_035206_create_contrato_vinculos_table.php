<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Um contrato pode estar em um ou mais processos e casos, e um processo ou caso em vários contratos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrato_processo', function (Blueprint $table) {
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->primary(['contrato_id', 'processo_id']);
        });

        Schema::create('contrato_caso', function (Blueprint $table) {
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->primary(['contrato_id', 'caso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrato_caso');
        Schema::dropIfExists('contrato_processo');
    }
};
