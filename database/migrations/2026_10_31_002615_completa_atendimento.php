<?php

use App\Support\NormalizadorBusca;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tela de Atendimento (Fase 3, bloco B1):
 * - descricao_busca: busca sem acento na descrição (convenção de busca).
 * - aviso_gravacao_em: quando o administrador foi avisado da gravação
 *   pendente, para avisar uma vez só (núcleo D-80, D-85).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->text('descricao_busca')->nullable()->after('descricao');
            $table->dateTime('aviso_gravacao_em')->nullable()->after('link_gravacao');
        });

        // Toda coluna de busca tem índice. Texto longo no MySQL só aceita índice de prefixo.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE atendimentos ADD INDEX atendimentos_descricao_busca_index (descricao_busca(191))');
        } else {
            Schema::table('atendimentos', fn (Blueprint $table) => $table->index('descricao_busca'));
        }

        DB::table('atendimentos')->orderBy('id')->each(function (object $atendimento): void {
            DB::table('atendimentos')->where('id', $atendimento->id)->update([
                'descricao_busca' => NormalizadorBusca::normalizar($atendimento->descricao),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->dropIndex('atendimentos_descricao_busca_index');
            $table->dropColumn(['descricao_busca', 'aviso_gravacao_em']);
        });
    }
};
