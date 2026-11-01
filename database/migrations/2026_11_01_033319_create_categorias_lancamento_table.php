<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categorias dos lançamentos financeiros, cadastradas pelo administrador. "Eh salario" marca
 * os pagamentos de salário, que as regras de rateio podem excluir da base de cálculo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_lancamento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('nome_busca', 80)->unique();
            $table->boolean('eh_salario')->default(false);
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_lancamento');
    }
};
