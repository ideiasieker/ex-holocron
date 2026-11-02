<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Models\Contato;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Une cadastros de contato repetidos (mesmo nome, criados pela importação do Astrea).
 * O principal é o que tem mais processos; em empate, o que tem pasta; depois o de menor id.
 * Todas as referências vão para o principal e os duplicados vão para a lixeira (soft delete).
 */
class UniaoDeContatos
{
    /** Campos que o principal recebe do duplicado quando estão vazios no principal. */
    private const CAMPOS_PREENCHIDOS = [
        'rg', 'ctps', 'pis', 'titulo_eleitor', 'cnh', 'certificado_reservista', 'data_nascimento', 'profissao',
        'estado_civil', 'nome_mae', 'nome_pai', 'naturalidade', 'nacionalidade', 'atividade_economica',
        'nome_fantasia', 'codigo_pasta',
    ];

    /** Tabelas-vínculo com chave única: a linha do duplicado que colide com o principal é apagada. */
    private const VINCULOS_UNICOS = [
        'processo_contato' => ['processo_id', 'qualificacao_id'],
        'caso_contato' => ['caso_id', 'qualificacao_id'],
        'atendimento_contato' => ['atendimento_id'],
    ];

    /**
     * @return array{grupos: int, unidos: int, pastasMantidas: int}
     */
    public function unirDuplicados(bool $simular = false): array
    {
        $resultado = ['grupos' => 0, 'unidos' => 0, 'pastasMantidas' => 0];

        $nomes = Contato::query()->select('nome_busca')->groupBy('nome_busca')
            ->havingRaw('count(*) > 1')->orderBy('nome_busca')->pluck('nome_busca');

        foreach ($nomes as $nome) {
            $cadastros = $this->ordenarPorPrincipal(Contato::query()->where('nome_busca', $nome)->get());
            $principal = $cadastros->shift();
            $resultado['grupos']++;

            if ($simular) {
                $resultado['unidos'] += $cadastros->count();

                continue;
            }

            foreach ($cadastros as $duplicado) {
                DB::transaction(function () use ($principal, $duplicado, &$resultado): void {
                    $resultado['pastasMantidas'] += $this->unir($principal, $duplicado);
                    $resultado['unidos']++;
                });
            }
        }

        return $resultado;
    }

    /**
     * @param  Collection<int, Contato>  $cadastros
     * @return Collection<int, Contato>
     */
    private function ordenarPorPrincipal(Collection $cadastros): Collection
    {
        return $cadastros->map(fn (Contato $contato): array => [
            'contato' => $contato,
            'processos' => DB::table('processo_contato')->where('contato_id', $contato->id)->count(),
            'pasta' => DB::table('pastas_onedrive')->where('referencia_type', 'contato')->where('referencia_id', $contato->id)->exists() ? 1 : 0,
        ])
            ->sortBy([['processos', 'desc'], ['pasta', 'desc'], ['contato.id', 'asc']])
            ->pluck('contato')
            ->values();
    }

    /**
     * Move as referências do duplicado para o principal e o manda para a lixeira.
     * Devolve quantas pastas do OneDrive ficaram no duplicado (tipo já existente no principal).
     */
    private function unir(Contato $principal, Contato $duplicado): int
    {
        $de = $duplicado->id;
        $para = $principal->id;

        $this->moverLinhas('processo_contato', 'contato_id', $de, $para, self::VINCULOS_UNICOS['processo_contato']);
        $this->moverLinhas('caso_contato', 'contato_id', $de, $para, self::VINCULOS_UNICOS['caso_contato']);
        $this->moverLinhas('atendimento_contato', 'contato_id', $de, $para, self::VINCULOS_UNICOS['atendimento_contato']);

        $this->moverEmpresas($de, $para);

        foreach (['contato_emails', 'contato_enderecos', 'contato_telefones', 'contratos', 'lancamentos', 'users'] as $tabela) {
            DB::table($tabela)->where('contato_id', $de)->update(['contato_id' => $para]);
        }

        $this->moverLinhas('lembretes_enviados', 'contato_id', $de, $para, ['tipo', 'registro_id', 'inicio_registro'], apagarConflitos: false);
        $this->moverLinhas('etiquetaveis', 'etiquetavel_id', $de, $para, ['etiqueta_id'], filtro: ['etiquetavel_type' => 'contato'], apagarConflitos: true);

        DB::table('contatos')->where('pessoa_juridica_id', $de)->update(['pessoa_juridica_id' => $para]);
        DB::table('contatos')->where('indicado_por_id', $de)->update(['indicado_por_id' => $para]);
        DB::table('contatos')->where('responsavel_espolio_id', $de)->update(['responsavel_espolio_id' => $para]);

        foreach (['importacoes_externas', 'solicitacoes_exclusao', 'solicitacoes_remarcacao', 'sugestoes_ia', 'bloqueios_honorario'] as $tabela) {
            DB::table($tabela)->where('referencia_type', 'contato')->where('referencia_id', $de)->update(['referencia_id' => $para]);
        }

        $pastasMantidas = $this->moverPastas($de, $para);

        $this->preencherCampos($principal, $duplicado);

        $duplicado->motivo_exclusao = "Unido ao cadastro #{$para} (mesmo nome na importação do Astrea)";
        $duplicado->delete();

        app(Auditoria::class)->registrar(
            acao: AcaoAuditoria::Excluir,
            entidade: 'contatos',
            entidadeId: $de,
            entidadeCodigoPublico: $duplicado->codigo_publico,
            dadosAntes: ['nome' => $duplicado->nome],
            dadosDepois: ['unido_a' => $para, 'nome_principal' => $principal->nome],
            usuarioId: null,
        );

        return $pastasMantidas;
    }

    /**
     * @param  list<string>  $colunasDaChave  colunas, além da do vínculo, que formam a chave única
     * @param  array<string, mixed>  $filtro
     */
    private function moverLinhas(string $tabela, string $coluna, int $de, int $para, array $colunasDaChave, array $filtro = [], bool $apagarConflitos = true): void
    {
        $linhas = DB::table($tabela)->where($coluna, $de)->where($filtro)->get();

        foreach ($linhas as $linha) {
            $conflito = DB::table($tabela)->where($coluna, $para)->where($filtro)
                ->where(function ($consulta) use ($colunasDaChave, $linha): void {
                    foreach ($colunasDaChave as $chave) {
                        $consulta->where($chave, $linha->{$chave});
                    }
                })
                ->exists();

            if (! $conflito) {
                DB::table($tabela)->where('id', $linha->id)->update([$coluna => $para]);
            } elseif ($apagarConflitos) {
                DB::table($tabela)->where('id', $linha->id)->delete();
            }
        }
    }

    /**
     * Empresas: vínculo contato → empresa (contato_empresa), nos dois sentidos.
     * Vínculo que ficaria de um cadastro para ele mesmo, ou repetido, é apagado.
     */
    private function moverEmpresas(int $de, int $para): void
    {
        DB::table('contato_empresa')
            ->where(fn ($consulta) => $consulta->where('contato_id', $de)->where('empresa_id', $para))
            ->orWhere(fn ($consulta) => $consulta->where('contato_id', $para)->where('empresa_id', $de))
            ->orWhere(fn ($consulta) => $consulta->where('contato_id', $de)->where('empresa_id', $de))
            ->delete();

        $this->moverLinhas('contato_empresa', 'contato_id', $de, $para, ['empresa_id']);
        $this->moverLinhas('contato_empresa', 'empresa_id', $de, $para, ['contato_id']);
    }

    /**
     * Pastas do OneDrive: passam para o principal quando ele não tem pasta do mesmo tipo.
     * Caso contrário ficam no duplicado (para conferência manual).
     */
    private function moverPastas(int $de, int $para): int
    {
        $mantidas = 0;

        foreach (DB::table('pastas_onedrive')->where('referencia_type', 'contato')->where('referencia_id', $de)->get() as $pasta) {
            $ja = DB::table('pastas_onedrive')->where('referencia_type', 'contato')->where('referencia_id', $para)->where('tipo', $pasta->tipo)->exists();

            if ($ja) {
                $mantidas++;

                continue;
            }

            DB::table('pastas_onedrive')->where('id', $pasta->id)->update(['referencia_id' => $para]);
        }

        return $mantidas;
    }

    /**
     * Preenche no principal o que estiver vazio no principal e preenchido no duplicado.
     */
    private function preencherCampos(Contato $principal, Contato $duplicado): void
    {
        $dados = [];

        foreach (self::CAMPOS_PREENCHIDOS as $campo) {
            if (blank($principal->{$campo}) && filled($duplicado->{$campo})) {
                $dados[$campo] = $duplicado->{$campo};
            }
        }

        if (blank($principal->cpf_cnpj) && filled($duplicado->cpf_cnpj)) {
            DB::table('contatos')->where('id', $duplicado->id)->update(['cpf_cnpj' => null]);
            $dados['cpf_cnpj'] = $duplicado->cpf_cnpj;
        }

        if ($duplicado->perfil?->value === 'cliente' && $principal->perfil?->value !== 'cliente') {
            $dados['perfil'] = 'cliente';
        }

        if (filled($duplicado->observacoes)) {
            $dados['observacoes'] = trim(($principal->observacoes ?? '')."\n".$duplicado->observacoes);
        }

        if ($dados !== []) {
            DB::table('contatos')->where('id', $principal->id)->update($dados);
        }
    }
}
