<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Informações complementares: tipo da conta bancária e dados do óbito (autorizado pelo administrador em 03/11/2026).
 */
return new class extends Migration
{
    private const COLUNAS = [
        'conta_tipo', 'local_obito', 'cartorio_obito', 'livro_obito', 'pagina_obito', 'termo_obito',
        'testamento', 'bens_inventariar', 'descricao_bens', 'inventariante_nome', 'inventariante_contato', 'herdeiros',
    ];

    public function up(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->string('conta_tipo', 10)->nullable();
            $table->string('local_obito', 255)->nullable();
            $table->string('cartorio_obito', 255)->nullable();
            $table->string('livro_obito', 30)->nullable();
            $table->string('pagina_obito', 30)->nullable();
            $table->string('termo_obito', 30)->nullable();
            $table->string('testamento', 10)->nullable();
            $table->string('bens_inventariar', 10)->nullable();
            $table->text('descricao_bens')->nullable();
            $table->string('inventariante_nome', 255)->nullable();
            $table->string('inventariante_contato', 255)->nullable();
            $table->json('herdeiros')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->dropColumn(self::COLUNAS);
        });
    }
};
