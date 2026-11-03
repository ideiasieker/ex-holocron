<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Converte os casos em processos. Não apaga nada: as tabelas de casos ficam para conferência.
     *
     * 1. Processos existentes recebem a etapa pela situação: ativo e suspenso viram Em andamento;
     *    arquivado e encerrado viram Concluído (sem motivo, que o usuário preenche depois).
     * 2. Casos sem processo viram processos na etapa Fazer, do tipo extrajudicial (sem CNJ até o protocolo),
     *    com os contatos e responsáveis do caso.
     * 3. Casos que já têm processo mantêm o processo; a descrição do caso vai para o objeto, se estiver vazio.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('processos')->whereIn('situacao', ['ativo', 'suspenso'])->update(['etapa' => 'em_andamento']);
            DB::table('processos')->whereIn('situacao', ['arquivado', 'encerrado'])->update(['etapa' => 'concluido']);

            // Depois da remoção de Casos (2026_11_03_110000) a tabela não existe mais: nada a converter.
            if (! Schema::hasTable('casos')) {
                return;
            }

            DB::table('casos')->whereNull('processo_id')->orderBy('id')->get()->each(function (object $caso): void {
                $processoId = DB::table('processos')->insertGetId([
                    'codigo_publico' => (string) Str::uuid(),
                    'tipo' => 'extrajudicial',
                    'numero_cnj' => null,
                    'area_id' => $caso->area_id,
                    'objeto' => $caso->descricao,
                    'situacao' => 'ativo',
                    'etapa' => 'fazer',
                    'nivel_acesso' => $caso->nivel_acesso,
                    'equipe_id' => $caso->equipe_id,
                    'regra_rateio_id' => $caso->regra_rateio_id,
                    'criado_por' => $caso->criado_por,
                    'created_at' => $caso->created_at,
                    'updated_at' => $caso->updated_at,
                    'deleted_at' => $caso->deleted_at,
                    'excluido_por' => $caso->excluido_por,
                    'excluido_em' => $caso->excluido_em,
                    'motivo_exclusao' => $caso->motivo_exclusao,
                ]);

                DB::table('casos')->where('id', $caso->id)->update(['processo_id' => $processoId]);

                DB::table('caso_contato')->where('caso_id', $caso->id)->get()->each(function (object $vinculo) use ($processoId): void {
                    DB::table('processo_contato')->insertOrIgnore([
                        'processo_id' => $processoId,
                        'contato_id' => $vinculo->contato_id,
                        'qualificacao_id' => $vinculo->qualificacao_id,
                        'polo' => $vinculo->polo,
                        'principal' => $vinculo->principal,
                        'created_at' => $vinculo->created_at,
                        'updated_at' => $vinculo->updated_at,
                    ]);
                });

                DB::table('caso_usuario')->where('caso_id', $caso->id)->get()->each(function (object $vinculo) use ($processoId): void {
                    DB::table('processo_usuario')->insertOrIgnore([
                        'processo_id' => $processoId,
                        'usuario_id' => $vinculo->usuario_id,
                        'papel' => $vinculo->papel,
                        'created_at' => $vinculo->created_at,
                        'updated_at' => $vinculo->updated_at,
                    ]);
                });
            });

            DB::table('casos')->whereNotNull('processo_id')->orderBy('id')->get()->each(function (object $caso): void {
                DB::table('processos')
                    ->where('id', $caso->processo_id)
                    ->where(fn ($consulta) => $consulta->whereNull('objeto')->orWhere('objeto', ''))
                    ->update(['objeto' => $caso->descricao]);
            });
        });
    }

    /**
     * A conversão de dados não é desfeita automaticamente. As tabelas de casos permanecem para conferência.
     */
    public function down(): void
    {
        //
    }
};
