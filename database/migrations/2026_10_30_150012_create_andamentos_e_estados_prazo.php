<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - andamentos: movimentações do processo (DataJud, consulta ou manual).
 *   Prazo processual pode nascer de publicação, de andamento ou manual (D42).
 * - estados_prazo: estados do prazo como lista editável (núcleo D-84, D43).
 *   Os cinco estados do sistema têm "codigo" e não podem ser excluídos nem
 *   desativados.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const ESTADOS_DO_SISTEMA = [
        'aberto' => 'Aberto',
        'cumprido' => 'Cumprido',
        'perdido' => 'Perdido',
        'suspenso' => 'Suspenso',
        'cancelado' => 'Cancelado',
    ];

    public function up(): void
    {
        Schema::create('andamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->restrictOnDelete();
            $table->dateTime('data')->index();
            $table->text('descricao');
            $table->string('fonte', 20);
            $table->string('codigo_movimento', 20)->nullable();
            $table->string('id_externo')->nullable();
            $table->json('dados_estruturados')->nullable();
            $table->string('chave_deduplicacao')->unique();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('estados_prazo', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->string('nome', 40);
            $table->string('nome_busca', 40)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        $agora = now();

        foreach (self::ESTADOS_DO_SISTEMA as $codigo => $nome) {
            DB::table('estados_prazo')->insert([
                'codigo' => $codigo,
                'nome' => $nome,
                'nome_busca' => $codigo,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }

        Schema::table('prazos', function (Blueprint $table) {
            $table->foreignId('andamento_id')->nullable()->after('publicacao_id')->constrained('andamentos')->restrictOnDelete();
            $table->foreignId('estado_id')->nullable()->after('data_fim')->constrained('estados_prazo')->restrictOnDelete();
        });

        Schema::table('prazos', function (Blueprint $table) {
            $table->dropIndex(['situacao']);
            $table->dropColumn('situacao');
        });
    }

    public function down(): void
    {
        Schema::table('prazos', function (Blueprint $table) {
            $table->string('situacao', 20)->default('aberto')->index();
            $table->dropConstrainedForeignId('estado_id');
            $table->dropConstrainedForeignId('andamento_id');
        });

        Schema::dropIfExists('estados_prazo');
        Schema::dropIfExists('andamentos');
    }
};
