<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regras_retencao', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->decimal('percentual', 5, 2);
            $table->boolean('excluir_salarios')->default(true);
            $table->foreignId('caixa_destino_id')->constrained('caixas');
            $table->date('vigencia_inicio');
            $table->date('vigencia_fim')->nullable();
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Cada transferência automática de retenção aponta para o lançamento que a originou.
        Schema::table('transferencias_caixa', function (Blueprint $table) {
            $table->foreignId('lancamento_retencao_id')->nullable()->constrained('lancamentos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transferencias_caixa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lancamento_retencao_id');
        });

        Schema::dropIfExists('regras_retencao');
    }
};
