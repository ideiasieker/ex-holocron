<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pastas do OneDrive liberadas pelo administrador a um usuário (D60;
 * especificação 8.6). Somam-se às pastas dos clientes dos processos em que o
 * usuário está associado, que ele vê automaticamente. Revogar é exclusão
 * lógica, com motivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pastas_liberadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->string('item_id');
            $table->string('nome');
            $table->string('caminho', 1000)->nullable();
            $table->foreignId('liberado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();

            $table->index(['usuario_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pastas_liberadas');
    }
};
