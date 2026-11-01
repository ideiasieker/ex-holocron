<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contrato ou procuração gerado para o cliente. O plano de pagamento gera os lançamentos quando o assinado volta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('contatos')->restrictOnDelete();
            $table->string('tipo', 20)->default('contrato');
            $table->string('situacao', 20)->default('gerado')->index();
            $table->date('data_assinatura')->nullable();
            $table->decimal('valor_inicial', 12, 2)->nullable();
            $table->decimal('valor_parcela', 12, 2)->nullable();
            $table->unsignedSmallInteger('quantidade_parcelas')->default(0);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos');
    }
};
