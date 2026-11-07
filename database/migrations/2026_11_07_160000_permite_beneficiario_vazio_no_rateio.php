<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Beneficiário opcional: a linha "Responsável do processo" não tem usuário fixo, e a parte sem
     * responsável fica pendente em lancamento_rateio (decisão de 07/11/2026, etapa 24).
     */
    public function up(): void
    {
        Schema::table('regras_rateio_itens', function (Blueprint $tabela): void {
            $tabela->unsignedBigInteger('beneficiario_id')->nullable()->change();
        });

        Schema::table('lancamento_rateio', function (Blueprint $tabela): void {
            $tabela->unsignedBigInteger('beneficiario_id')->nullable()->change();
        });
    }

    /**
     * Só volta a obrigatório quando não há linhas sem beneficiário.
     */
    public function down(): void
    {
        Schema::table('regras_rateio_itens', function (Blueprint $tabela): void {
            $tabela->unsignedBigInteger('beneficiario_id')->nullable(false)->change();
        });

        Schema::table('lancamento_rateio', function (Blueprint $tabela): void {
            $tabela->unsignedBigInteger('beneficiario_id')->nullable(false)->change();
        });
    }
};
