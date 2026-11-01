<?php

namespace App\Console\Commands;

use App\Models\ImportacaoExterna;
use App\Models\Processo;
use App\Models\Tarefa;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Exporta, em JSON, o que é preciso para conferir a importação do Astrea com os cadastros do Holocron.
 * Só lê: não grava nada no banco. O arquivo tem dados de clientes: guardar só no computador do escritório.
 */
#[Signature('astrea:exportar-ligacoes {arquivo=/tmp/astrea-ligacoes.json}')]
#[Description('Exporta as ligações do Astrea (importação, processos, clientes, responsáveis e tarefas) em JSON. Não altera nada.')]
class AstreaExportarLigacoes extends Command
{
    public function handle(): int
    {
        $dados = [
            'gerado_em' => now()->toIso8601String(),
            'importacoes' => ImportacaoExterna::query()
                ->where('origem', 'astrea')
                ->get(['entidade', 'codigo_externo', 'referencia_type', 'referencia_id'])
                ->map(fn (ImportacaoExterna $i): array => [
                    'entidade' => $i->entidade,
                    'codigo' => $i->codigo_externo,
                    'tipo' => $i->referencia_type,
                    'id' => $i->referencia_id,
                ])->values()->all(),
            'processos' => Processo::query()->with(['contatos:id,nome', 'responsaveis:id,name,email'])
                ->get(['id', 'codigo_publico', 'codigo_pasta', 'numero_cnj', 'objeto'])
                ->map(fn (Processo $p): array => [
                    'id' => $p->id,
                    'codigo_publico' => $p->codigo_publico,
                    'pasta' => $p->codigo_pasta,
                    'numero_cnj' => $p->numero_cnj,
                    'objeto' => $p->objeto,
                    'clientes' => $p->contatos->map(fn ($c): array => ['id' => $c->id, 'nome' => $c->nome, 'principal' => (bool) $c->pivot->principal])->values()->all(),
                    'responsaveis' => $p->responsaveis->map(fn ($u): array => ['id' => $u->id, 'nome' => $u->name, 'email' => $u->email])->values()->all(),
                ])->values()->all(),
            'tarefas' => Tarefa::query()->whereNotNull('processo_id')->get(['id', 'processo_id', 'descricao', 'concluida_em'])
                ->map(fn (Tarefa $t): array => ['id' => $t->id, 'processo_id' => $t->processo_id, 'descricao' => $t->descricao, 'concluida' => $t->concluida_em !== null])
                ->values()->all(),
        ];

        $arquivo = (string) $this->argument('arquivo');
        File::put($arquivo, json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $this->info(sprintf(
            'Exportado em %s: %d importações, %d processos, %d tarefas. Nada foi alterado.',
            $arquivo, count($dados['importacoes']), count($dados['processos']), count($dados['tarefas']),
        ));

        return self::SUCCESS;
    }
}
