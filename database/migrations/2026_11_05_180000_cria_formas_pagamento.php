<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formas de pagamento dos lançamentos, cadastradas em Configurações › Listas (pedido de 05/11/2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formas_pagamento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 60);
            $table->string('nome_busca', 60)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        foreach (['Cartão de Crédito', 'Cartão de Débito', 'Pix', 'Dinheiro', 'Cheque'] as $nome) {
            DB::table('formas_pagamento')->insert([
                'nome' => $nome,
                'nome_busca' => mb_strtolower($nome),
                'ativo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('formas_pagamento');
    }
};
