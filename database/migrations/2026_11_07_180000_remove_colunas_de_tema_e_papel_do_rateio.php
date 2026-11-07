<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove as colunas dos temas e das personalizações (substituídos pela aparência única, D64)
     * e o campo papel da regra de rateio (decisão de 07/11/2026, etapa 24). Nenhum código as usa mais.
     */
    public function up(): void
    {
        Schema::table('preferencias_visuais', function (Blueprint $tabela): void {
            $tabela->dropColumn('cores');
        });

        Schema::table('escritorio_dados', function (Blueprint $tabela): void {
            $tabela->dropColumn(['tema_padrao', 'personalizacoes', 'temas_oferecidos']);
        });

        Schema::table('regras_rateio_itens', function (Blueprint $tabela): void {
            $tabela->dropColumn('papel');
        });
    }

    public function down(): void
    {
        Schema::table('preferencias_visuais', function (Blueprint $tabela): void {
            $tabela->json('cores')->nullable();
        });

        Schema::table('escritorio_dados', function (Blueprint $tabela): void {
            $tabela->string('tema_padrao', 40)->nullable();
            $tabela->json('personalizacoes')->nullable();
            $tabela->json('temas_oferecidos')->nullable();
        });

        Schema::table('regras_rateio_itens', function (Blueprint $tabela): void {
            $tabela->string('papel', 40)->nullable();
        });
    }
};
