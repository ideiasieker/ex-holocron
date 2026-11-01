<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anexos de mensagens internas: referência ao arquivo no OneDrive (o arquivo não é copiado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensagem_anexos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mensagem_interna_id')->constrained('mensagens_internas')->cascadeOnDelete();
            $table->string('onedrive_item_id', 255);
            $table->string('nome', 255);
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensagem_anexos');
    }
};
