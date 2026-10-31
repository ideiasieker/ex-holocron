<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vínculos entre processos (especificação 8.1; pedido do administrador em
 * 30/10/2026, Fase 3, bloco B3):
 *
 * - recurso: recurso com número próprio (ex.: agravo de instrumento). O
 *   recurso nos próprios autos mantém o número e fica como andamento.
 * - desdobramento: processo derivado com número próprio (incidente,
 *   cumprimento de sentença, embargos, processo desmembrado).
 * - apenso: processo que tramita junto do principal.
 *
 * processo_id é o recurso, desdobramento ou apenso; processo_principal_id é
 * o processo de origem. Cada processo tem no máximo uma origem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processo_vinculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_principal_id')->constrained('processos')->restrictOnDelete();
            $table->foreignId('processo_id')->constrained('processos')->restrictOnDelete();
            $table->string('tipo', 20)->index();
            $table->string('observacao')->nullable();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processo_vinculos');
    }
};
