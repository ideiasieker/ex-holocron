<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedido de remarcação de prazo (e, na E4, de audiência). Qualquer usuário
 * pede, com motivo; só Administrador ou Advogado Principal aprova
 * (núcleo D-85a; especificação 7.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacoes_remarcacao', function (Blueprint $table) {
            $table->id();
            $table->morphs('referencia');
            $table->json('dados_propostos');
            $table->text('motivo');
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->string('situacao', 20)->default('pendente')->index();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decidido_em')->nullable();
            $table->text('observacao_decisao')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitacoes_remarcacao');
    }
};
