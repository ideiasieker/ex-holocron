<?php

namespace App\Services;

use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\PastaOneDrive;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Visão completa da busca por cliente: para cada cliente encontrado, tudo que está ligado a ele
 * (tarefas, prazos, audiências, eventos, recursos e desdobramentos, atendimentos, contatos e pastas).
 * Respeita a visibilidade de cada usuário.
 */
class BuscaPorCliente
{
    private const LIMITE_POR_SECAO = 20;

    public function __construct(private User $usuario) {}

    /**
     * @return Collection<int, array{cliente: array{id: int, nome: string, url: string}, secoes: array<string, list<array{titulo: string, detalhe: string, url: string}>>}>
     */
    public function porCliente(string $termo): Collection
    {
        if (mb_strlen(trim($termo)) < 2) {
            return collect();
        }

        return Contato::query()
            ->pesquisar($termo)
            ->orderBy('nome')
            ->limit(20)
            ->get()
            ->map(fn (Contato $cliente): array => $this->grupo($cliente));
    }

    /**
     * @return array{cliente: array{id: int, nome: string, url: string}, secoes: array<string, list<array{titulo: string, detalhe: string, url: string}>>}
     */
    private function grupo(Contato $cliente): array
    {
        $processos = Processo::query()->visiveisPara($this->usuario)
            ->whereHas('contatos', fn ($contatos) => $contatos->whereKey($cliente->id))
            ->pluck('id');
        $atendimentos = $cliente->atendimentos()->pluck('atendimentos.id');

        return [
            'cliente' => ['id' => $cliente->id, 'nome' => (string) $cliente->nome, 'url' => route('contatos.show', $cliente)],
            'secoes' => [
                'Processos' => $this->processos($processos),
                'Tarefas' => $this->tarefas($processos, $atendimentos),
                'Prazos' => $this->prazos($processos),
                'Audiências' => $this->audiencias($processos),
                'Eventos' => $this->eventos($processos),
                'Recursos e desdobramentos' => $this->vinculos($processos),
                'Atendimentos' => $this->atendimentos($atendimentos),
                'Contatos' => [['titulo' => (string) $cliente->nome, 'detalhe' => 'Cliente', 'url' => route('contatos.show', $cliente)]],
                'Pastas' => $this->pastas($cliente, $processos),
            ],
        ];
    }

    private function processos(Collection $ids): array
    {
        return Processo::query()->whereIn('id', $ids)->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Processo $p): array => [
                'titulo' => $p->numeroCnjFormatado() ?? 'Processo sem número',
                'detalhe' => (string) $p->tipo_acao,
                'url' => route('processos.show', $p),
            ])->all();
    }

    private function tarefas(Collection $processos, Collection $atendimentos): array
    {
        return Tarefa::query()->visiveisPara($this->usuario)
            ->where(fn ($consulta) => $consulta->whereIn('processo_id', $processos)->orWhereIn('atendimento_id', $atendimentos))
            ->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Tarefa $t): array => ['titulo' => (string) $t->descricao, 'detalhe' => $t->data?->format('d/m/Y') ?? '', 'url' => route('tarefas.show', $t)])
            ->all();
    }

    private function prazos(Collection $processos): array
    {
        return Prazo::query()->visiveisPara($this->usuario)->whereIn('processo_id', $processos)->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Prazo $p): array => ['titulo' => (string) $p->descricao, 'detalhe' => $p->data_fim?->format('d/m/Y') ?? '', 'url' => route('prazos.show', $p)])
            ->all();
    }

    private function audiencias(Collection $processos): array
    {
        return Audiencia::query()->visiveisPara($this->usuario)->whereIn('processo_id', $processos)->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Audiencia $a): array => ['titulo' => (string) ($a->tipo?->rotulo() ?? 'Audiência'), 'detalhe' => $a->data_hora?->format('d/m/Y H:i') ?? '', 'url' => route('audiencias.show', $a)])
            ->all();
    }

    private function eventos(Collection $processos): array
    {
        return Evento::query()->visiveisPara($this->usuario)->whereIn('processo_id', $processos)->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Evento $e): array => ['titulo' => (string) $e->titulo, 'detalhe' => $e->inicio?->format('d/m/Y H:i') ?? '', 'url' => route('eventos.show', $e)])
            ->all();
    }

    private function vinculos(Collection $processos): array
    {
        return ProcessoVinculo::query()
            ->with(['processo'])
            ->where(fn ($consulta) => $consulta->whereIn('processo_principal_id', $processos)->orWhereIn('processo_id', $processos))
            ->limit(self::LIMITE_POR_SECAO)->get()
            ->filter(fn (ProcessoVinculo $v): bool => $v->processo?->visivelPara($this->usuario) ?? false)
            ->map(fn (ProcessoVinculo $v): array => [
                'titulo' => $v->processo?->numeroCnjFormatado() ?? 'Processo sem número',
                'detalhe' => $v->tipo?->rotulo() ?? '',
                'url' => route('processos.show', $v->processo),
            ])->values()->all();
    }

    private function atendimentos(Collection $ids): array
    {
        return Atendimento::query()->whereIn('id', $ids)->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (Atendimento $a): array => ['titulo' => (string) ($a->descricao ?? 'Atendimento'), 'detalhe' => $a->realizado_em?->format('d/m/Y') ?? '', 'url' => route('atendimentos.show', $a)])
            ->all();
    }

    private function pastas(Contato $cliente, Collection $processos): array
    {
        return PastaOneDrive::query()
            ->whereIn('tipo', [PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR])
            ->where(fn ($consulta) => $consulta
                ->where(fn ($c) => $c->where('referencia_type', 'contato')->where('referencia_id', $cliente->id))
                ->orWhere(fn ($p) => $p->where('referencia_type', 'processo')->whereIn('referencia_id', $processos)))
            ->limit(self::LIMITE_POR_SECAO)->get()
            ->map(fn (PastaOneDrive $p): array => [
                'titulo' => (string) $p->nome,
                'detalhe' => $p->tipo === PastaOneDrive::PRINCIPAL ? 'Atual' : 'Anterior',
                'url' => route('arquivos.index', ['pasta' => $p->item_id]),
            ])->all();
    }
}
