<?php

use App\Support\NormalizadorBusca;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tela de Casos (Fase 3, bloco B2): busca sem acento na descrição do caso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casos', function (Blueprint $table) {
            $table->text('descricao_busca')->nullable()->after('descricao');
        });

        // Toda coluna de busca tem índice. Texto longo no MySQL só aceita índice de prefixo.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE casos ADD INDEX casos_descricao_busca_index (descricao_busca(191))');
        } else {
            Schema::table('casos', fn (Blueprint $table) => $table->index('descricao_busca'));
        }

        DB::table('casos')->orderBy('id')->each(function (object $caso): void {
            DB::table('casos')->where('id', $caso->id)->update([
                'descricao_busca' => NormalizadorBusca::normalizar($caso->descricao),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('casos', function (Blueprint $table) {
            $table->dropIndex('casos_descricao_busca_index');
            $table->dropColumn('descricao_busca');
        });
    }
};
