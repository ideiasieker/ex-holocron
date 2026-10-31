<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alerta de conflito de interesse (núcleo D-17, D-17a): a qualificação diz se
 * o contato está do lado contrário ao cliente. A lista é editável (D-61), por
 * isso a marca não depende do nome.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qualificacoes', function (Blueprint $table) {
            $table->boolean('parte_contraria')->default(false)->after('representa_cliente');
        });

        DB::table('qualificacoes')->where('nome_busca', 'parte contraria')->update(['parte_contraria' => true]);
    }

    public function down(): void
    {
        Schema::table('qualificacoes', function (Blueprint $table) {
            $table->dropColumn('parte_contraria');
        });
    }
};
