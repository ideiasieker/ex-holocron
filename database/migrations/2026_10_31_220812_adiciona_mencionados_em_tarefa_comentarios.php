<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuários mencionados com "@" no comentário da tarefa (pedido do
 * administrador em 31/10/2026, como no Astrea).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tarefa_comentarios', function (Blueprint $table) {
            $table->json('mencionados')->nullable()->after('texto');
        });
    }

    public function down(): void
    {
        Schema::table('tarefa_comentarios', function (Blueprint $table) {
            $table->dropColumn('mencionados');
        });
    }
};
