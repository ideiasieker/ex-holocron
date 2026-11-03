<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Remove Casos do sistema. Caso é processo na etapa Fazer, até o protocolo.
     *
     * 1. Casos que ainda não viraram processo viram processos na etapa Fazer (extrajudicial), com contatos,
     *    responsáveis e histórico.
     * 2. Regras de rateio com escopo "caso" passam ao escopo "processo" (mesma regra, D18).
     * 3. Permissões do módulo "casos" são apagadas.
     * 4. As colunas caso_id saem de tarefas, audiências, eventos, lançamentos e bloqueios de honorário.
     * 5. As tabelas de casos e o vínculo contrato_caso são apagados.
     *
     * Não é reversível: a descrição e o histórico dos casos ficam nos processos, mas a estrutura de caso não volta.
     */
    public function up(): void
    {
        if (Schema::hasTable('casos')) {
            $this->converterCasosRestantes();
        }

        if (Schema::hasTable('regras_rateio')) {
            DB::table('regras_rateio')->where('escopo', 'caso')->update(['escopo' => 'processo']);
        }

        if (Schema::hasTable('permissoes_perfil')) {
            DB::table('permissoes_perfil')->where('modulo', 'casos')->delete();
        }

        foreach (['tarefas', 'audiencias', 'eventos', 'lancamentos', 'bloqueios_honorario'] as $tabela) {
            if (Schema::hasTable($tabela) && Schema::hasColumn($tabela, 'caso_id')) {
                Schema::table($tabela, function (Blueprint $table): void {
                    $table->dropConstrainedForeignId('caso_id');
                });
            }
        }

        Schema::dropIfExists('contrato_caso');
        Schema::dropIfExists('caso_linha_tempo');
        Schema::dropIfExists('caso_usuario');
        Schema::dropIfExists('caso_contato');
        Schema::dropIfExists('casos');
    }

    public function down(): void
    {
        //
    }

    private function converterCasosRestantes(): void
    {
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

            DB::table('caso_linha_tempo')->where('caso_id', $caso->id)->orderBy('id')->get()->each(function (object $linha) use ($processoId): void {
                DB::table('processo_linha_tempo')->insert([
                    'processo_id' => $processoId,
                    'tipo' => $linha->tipo,
                    'descricao' => $linha->descricao,
                    'dados' => $linha->dados,
                    'usuario_id' => $linha->usuario_id,
                    'ocorrido_em' => $linha->ocorrido_em,
                    'created_at' => $linha->created_at,
                    'updated_at' => $linha->updated_at,
                    'deleted_at' => $linha->deleted_at,
                    'excluido_por' => $linha->excluido_por,
                    'excluido_em' => $linha->excluido_em,
                    'motivo_exclusao' => $linha->motivo_exclusao,
                ]);
            });
        });
    }
};
