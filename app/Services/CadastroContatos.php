<?php

namespace App\Services;

use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\Tarefa;
use App\Models\User;
use App\Support\Avisos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro e edição do contato com telefones, e-mails e endereços
 * (especificação 8.1, Clientes). Cuida também dos avisos do núcleo:
 * contato sem CPF ou CNPJ (D-92) e data de óbito (D-98 a D-101).
 */
class CadastroContatos
{
    public const AVISO_SEM_DOCUMENTO = 'contato_sem_documento';

    public const AVISO_OBITO = 'contato_falecido';

    /**
     * @param  array<string, mixed>  $dados  Campos do contato, mais "telefones", "emails", "enderecos" e "responsavel_espolio_nome".
     */
    public function criar(array $dados): Contato
    {
        $contato = DB::transaction(function () use ($dados): Contato {
            $contato = new Contato;
            $this->preencher($contato, $dados);
            $contato->save();
            $this->sincronizarListas($contato, $dados);

            return $contato;
        });

        $this->avisarDocumento($contato, novo: true);

        if (app(NomesDuplicados::class)->contatoTemHomonimo($contato)) {
            Avisos::paraAdministradores('nome_duplicado', 'Nome duplicado', "O contato {$contato->nome} tem outro cadastro com o mesmo nome. Confira.", ['contato_id' => $contato->id]);
        }

        if ($contato->data_obito !== null) {
            $this->avisarObito($contato);
        }

        return $contato;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(Contato $contato, array $dados): Contato
    {
        $tinhaDocumento = filled($contato->cpf_cnpj);
        $tinhaObito = $contato->data_obito !== null;
        $nomeAnterior = $contato->nome;

        DB::transaction(function () use ($contato, $dados): void {
            $this->preencher($contato, $dados);
            $contato->save();
            $this->sincronizarListas($contato, $dados);
        });

        if ($tinhaDocumento !== filled($contato->cpf_cnpj)) {
            $this->avisarDocumento($contato, novo: false);
        }

        if (! $tinhaObito && $contato->data_obito !== null) {
            $this->avisarObito($contato);
        }

        if ($nomeAnterior !== $contato->nome && app(NomesDuplicados::class)->contatoTemHomonimo($contato)) {
            Avisos::paraAdministradores('nome_duplicado', 'Nome duplicado', "O contato {$contato->nome} tem outro cadastro com o mesmo nome. Confira.", ['contato_id' => $contato->id]);
        }

        return $contato;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function preencher(Contato $contato, array $dados): void
    {
        $nomeEspolio = trim((string) ($dados['responsavel_espolio_nome'] ?? ''));

        // Sites e redes sociais: sem linhas em branco.
        if (array_key_exists('sites_redes', $dados)) {
            $dados['sites_redes'] = collect((array) $dados['sites_redes'])
                ->map(fn ($site): string => trim((string) $site))
                ->filter(fn (string $site): bool => $site !== '')
                ->values()
                ->all();
        }

        // Responsável pelo espólio cadastrado na própria ficha do falecido (D-100).
        if ($nomeEspolio !== '' && empty($dados['responsavel_espolio_id'])) {
            $dados['responsavel_espolio_id'] = Contato::query()->create([
                'tipo_pessoa' => TipoPessoa::Fisica,
                'nome' => $nomeEspolio,
            ])->id;
        }

        if (array_key_exists('responsaveis', $dados)) {
            $contato->responsavel_id = $dados['responsaveis'][0] ?? null;
        }

        $contato->fill(collect($dados)->only($contato->getFillable())->all());

        // A empresa principal (primeira da lista) fica também na coluna antiga.
        $empresas = $this->empresasEnviadas($contato, $dados);
        if ($empresas !== null) {
            $contato->pessoa_juridica_id = $empresas[0] ?? null;
        }
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function sincronizarListas(Contato $contato, array $dados): void
    {
        if (array_key_exists('responsaveis', $dados)) {
            $contato->responsaveis()->sync($dados['responsaveis']);
        }

        $this->sincronizar($contato->telefones(), $dados['telefones'] ?? []);
        $this->sincronizar($contato->emails(), $dados['emails'] ?? []);
        $this->sincronizar($contato->enderecos(), $dados['enderecos'] ?? []);

        $empresas = $this->empresasEnviadas($contato, $dados);
        if ($empresas !== null) {
            $contato->empresas()->sync(collect($empresas)->mapWithKeys(
                fn (int $empresa, int $ordem): array => [$empresa => ['principal' => $ordem === 0]],
            )->all());
        }
    }

    /**
     * Empresas do contato, a principal primeiro. Null quando o envio não trouxe empresas
     * (assim a ligação atual não é apagada por outros caminhos de gravação). Pessoa jurídica não tem empresa.
     *
     * @param  array<string, mixed>  $dados
     * @return list<int>|null
     */
    private function empresasEnviadas(Contato $contato, array $dados): ?array
    {
        if ($contato->tipo_pessoa === TipoPessoa::Juridica) {
            return [];
        }

        if (! array_key_exists('empresas', $dados) && ! array_key_exists('pessoa_juridica_id', $dados)) {
            return null;
        }

        $ids = array_key_exists('empresas', $dados) ? ($dados['empresas'] ?? []) : [$dados['pessoa_juridica_id']];

        return collect($ids)->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    /**
     * Atualiza os itens enviados, cria os novos e exclui (com motivo) os que
     * saíram da lista. Só um item fica como principal: o marcado ou o primeiro.
     *
     * @param  HasMany<covariant Model, Contato>  $relacao
     * @param  list<array<string, mixed>>  $itens
     */
    private function sincronizar(HasMany $relacao, array $itens): void
    {
        $existentes = $relacao->get()->keyBy('id');
        $mantidos = [];
        $temPrincipal = collect($itens)->contains(fn (array $item): bool => ! empty($item['principal']));

        foreach (array_values($itens) as $posicao => $item) {
            $item['principal'] = $temPrincipal ? ! empty($item['principal']) : $posicao === 0;
            $id = isset($item['id']) ? (int) $item['id'] : null;
            unset($item['id']);

            if ($id !== null && $existentes->has($id)) {
                $existentes[$id]->update($item);
                $mantidos[] = $id;

                continue;
            }

            $relacao->create($item);
        }

        foreach ($existentes->except($mantidos) as $removido) {
            $removido->excluir('Removido na edição do contato.');
        }
    }

    /**
     * Contato sem CPF ou CNPJ avisa os administradores. O aviso sai da lista
     * de não lidos quando o documento é preenchido (D-92).
     */
    private function avisarDocumento(Contato $contato, bool $novo): void
    {
        if (filled($contato->cpf_cnpj)) {
            DatabaseNotification::query()
                ->where('data->tipo', self::AVISO_SEM_DOCUMENTO)
                ->where('data->contato_id', $contato->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return;
        }

        Avisos::paraAdministradores(
            self::AVISO_SEM_DOCUMENTO,
            'Contato sem CPF ou CNPJ',
            ($novo ? 'Cadastrado' : 'Alterado')." sem documento: {$contato->nome}. Complete o cadastro.",
            ['contato_id' => $contato->id, 'url' => route('contatos.show', $contato)],
        );
    }

    /**
     * Data de óbito avisa os responsáveis pelos casos, processos e tarefas
     * ligados ao contato (D-101).
     */
    private function avisarObito(Contato $contato): void
    {
        $processos = $contato->processos()->with('responsaveis')->get();

        $tarefas = Tarefa::query()
            ->with('responsaveis')
            ->whereIn('processo_id', $processos->pluck('id'))
            ->get();

        $usuarios = $processos->flatMap->responsaveis
            ->merge($tarefas->flatMap->responsaveis)
            ->unique('id')
            ->filter(fn (User $usuario): bool => $usuario->ativo);

        foreach ($usuarios as $usuario) {
            Avisos::paraUsuario(
                $usuario,
                self::AVISO_OBITO,
                'Óbito de contato',
                "Foi registrado o óbito de {$contato->nome} em {$contato->data_obito->format('d/m/Y')}. Confira os processos e tarefas ligados a ele.",
                ['contato_id' => $contato->id, 'url' => route('contatos.show', $contato)],
            );
        }
    }
}
