<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Histórico do processo. O histórico dos casos vai para o processo ligado a cada caso.
     * A tabela de casos não é apagada aqui.
     */
    public function up(): void
    {
        Schema::create('processo_linha_tempo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->string('tipo', 40)->index();
            $table->text('descricao');
            $table->json('dados')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('ocorrido_em')->index();
            $table->timestamps();
            $table->camposExclusao();
        });

        DB::table('caso_linha_tempo')
            ->join('casos', 'casos.id', '=', 'caso_linha_tempo.caso_id')
            ->whereNotNull('casos.processo_id')
            ->orderBy('caso_linha_tempo.id')
            ->select([
                'casos.processo_id',
                'caso_linha_tempo.tipo',
                'caso_linha_tempo.descricao',
                'caso_linha_tempo.dados',
                'caso_linha_tempo.usuario_id',
                'caso_linha_tempo.ocorrido_em',
                'caso_linha_tempo.created_at',
                'caso_linha_tempo.updated_at',
                'caso_linha_tempo.deleted_at',
                'caso_linha_tempo.excluido_por',
                'caso_linha_tempo.excluido_em',
                'caso_linha_tempo.motivo_exclusao',
            ])
            ->chunk(500, function ($linhas): void {
                DB::table('processo_linha_tempo')->insert(
                    $linhas->map(fn (object $linha): array => (array) $linha)->all(),
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('processo_linha_tempo');
    }
};
