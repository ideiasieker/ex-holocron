<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Atendimento convertido em processo: o registro fica e acompanha o processo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->foreignId('processo_id')->nullable()->unique()->after('area_id')->constrained('processos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('processo_id');
        });
    }
};
