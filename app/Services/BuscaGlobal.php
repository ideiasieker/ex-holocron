<?php

namespace App\Services;

use App\Enums\Modulo;
use App\Enums\TipoVinculoProcesso;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\PastaOneDrive;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Busca global do Holocron: topbar (sugestões ao digitar) e tela de resultados.
 *
 * Cada linha tem: abas (em quais abas aparece), tipo, titulo, cliente,
 * detalhe, situacao e url. Só entram módulos que o usuário acessa e registros
 * que ele pode ver (três eixos de permissão). Acentos e maiúsculas são
 * ignorados nos campos normalizados (_busca) e, nos demais, pela collation do
 * banco (utf8mb4_unicode_ci em produção).
 *
 * @phpstan-type Linha array{abas: list<string>, tipo: string, titulo: string, cliente: string, detalhe: ?string, situacao: ?string, url: string}
 */
class BuscaGlobal
{
    /** Abas da tela de resultados, na ordem do pedido. */
    public const ABAS = [
        'todos' => 'Todos',
        'tarefas' => 'Tarefas',
        'prazos' => 'Prazos',
        'audiencias' => 'Audiências',
        'eventos' => 'Eventos',
        'processos' => 'Processos',
        'casos' => 'Casos',
        'recursos' => 'Recursos',
        'desdobramentos' => 'Desdobramentos',
        'atendimentos' => 'Atendimentos',
        'contatos' => 'Contatos',
        'pastas' => 'Pastas',
    ];

    /** Opções do seletor de itens por página. 0 significa todos em uma página. */
    public const OPCOES_POR_PAGINA = [10, 25, 50, 100, 0];

    /** Limite por fonte na tela de resultados. */
    public const LIMITE_RESULTADOS = 1000;

    /** Limite por fonte nas sugestões da topbar. */
    public const LIMITE_SUGESTOES = 3;

    public function __construct(private readonly User $usuario) {}

    /**
     * @return Collection<int, Linha>
     */
    public function buscar(string $termo, int $limite = self::LIMITE_RESULTADOS): Collection
    {
        $termo = trim($termo);

        if (mb_strlen($termo) < 2) {
            return collect();
        }

        return collect([
            $this->contatos($termo, $limite),
            $this->tarefas($termo, $limite),
            $this->casos($termo, $limite),
            $this->processos($termo, $limite),
            $this->pastas($termo, $limite),
            $this->prazos($termo, $limite),
            $this->audiencias($termo, $limite),
            $this->eventos($termo, $limite),
            $this->atendimentos($termo, $limite),
        ])->collapse()
            ->sortBy(fn (array $linha): string => Str::ascii(mb_strtolower($linha['tipo'].'|'.$linha['titulo'])))
            ->values();
    }

    /**
     * @param  Collection<int, Linha>  $linhas
     * @return Collection<int, Linha>
     */
    public static function daAba(Collection $linhas, string $aba): Collection
    {
        if ($aba === 'todos') {
            return $linhas;
        }

        return $linhas->filter(fn (array $linha): bool => in_array($aba, $linha['abas'], true))->values();
    }

    /**
     * Escapa o texto e destaca, sem diferenciar maiúsculas, cada ocorrência do termo.
     */
    public static function destacar(string $texto, string $termo): string
    {
        if (mb_strlen(trim($termo)) < 2) {
            return e($texto);
        }

        // Sem PREG_SPLIT_NO_EMPTY: as partes ímpares são sempre os trechos destacados.
        $partes = preg_split('/('.preg_quote(trim($termo), '/').')/iu', $texto, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$texto];

        return collect($partes)
            ->map(fn (string $parte, int $indice): string => $indice % 2 === 1 ? '<mark class="rounded bg-acento-suave px-0.5 text-titulo">'.e($parte).'</mark>' : e($parte))
            ->implode('');
    }

    /**
     * @param  Collection<int, Linha>  $linhas
     * @return array<string, int>
     */
    public static function contagens(Collection $linhas): array
    {
        return collect(array_keys(self::ABAS))
            ->mapWithKeys(fn (string $aba): array => [$aba => self::daAba($linhas, $aba)->count()])
            ->all();
    }

    /**
     * @return Collection<int, Linha>
     */
    private function contatos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Contatos)) {
            return collect();
        }

        $digitos = NormalizadorBusca::digitosDoNumero($termo);

        return Contato::query()->pesquisar($termo)
            ->when(strlen($digitos) >= 3, fn (Builder $consulta) => $consulta->orWhere('cpf_cnpj', 'like', "%{$digitos}%"))
            ->orderBy('nome')->limit($limite)->get()
            ->map(fn (Contato $contato): array => $this->linha(
                abas: ['contatos'],
                tipo: 'Contato',
                titulo: $contato->nome,
                cliente: '—',
                situacao: $contato->perfil?->rotulo(),
                url: route('contatos.show', $contato),
            ));
    }

    /**
     * @return Collection<int, Linha>
     */
    private function tarefas(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Tarefas)) {
            return collect();
        }

        return Tarefa::query()->visiveisPara($this->usuario)
            ->where(fn (Builder $consulta) => $consulta->pesquisar($termo)
                ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                ->orWhereHas('caso.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                ->orWhereHas('atendimento.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)))
            ->with(['processo.contatos', 'caso.contatos', 'atendimento.contatos'])
            ->orderBy('data')->limit($limite)->get()
            ->map(fn (Tarefa $tarefa): array => $this->linha(
                abas: ['tarefas'],
                tipo: 'Tarefa',
                titulo: $tarefa->descricao,
                cliente: $this->nomesDosContatos($tarefa->processo?->contatos ?? $tarefa->caso?->contatos ?? $tarefa->atendimento?->contatos),
                detalhe: $tarefa->data?->format('d/m/Y'),
                situacao: $tarefa->situacao?->rotulo(),
                url: route('tarefas.show', $tarefa),
            ));
    }

    /**
     * @return Collection<int, Linha>
     */
    private function casos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Casos)) {
            return collect();
        }

        return Caso::query()->visiveisPara($this->usuario)
            ->where(fn (Builder $consulta) => $consulta->pesquisar($termo)
                ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)))
            ->with('contatos')
            ->latest('id')->limit($limite)->get()
            ->map(fn (Caso $caso): array => $this->linha(
                abas: ['casos'],
                tipo: 'Caso',
                titulo: Str::limit((string) $caso->descricao, 80),
                cliente: $this->nomesDosContatos($caso->contatos),
                situacao: $caso->situacao?->rotulo(),
                url: route('casos.show', $caso),
            ));
    }

    /**
     * Processos entram em "Processos" e, conforme o vínculo, também em
     * "Recursos" ou "Desdobramentos". Cada processo aparece uma vez em "Todos".
     *
     * @return Collection<int, Linha>
     */
    private function processos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Processos)) {
            return collect();
        }

        $digitos = NormalizadorBusca::digitosDoNumero($termo);

        return Processo::query()->visiveisPara($this->usuario)
            ->where(function (Builder $consulta) use ($termo, $digitos): void {
                $consulta->pesquisar($termo)
                    ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                if (strlen($digitos) >= 3) {
                    $consulta->orWhere('numero_cnj', 'like', "%{$digitos}%");
                }
            })
            ->with(['contatos', 'vinculoDeOrigem'])
            ->latest('id')->limit($limite)->get()
            ->map(function (Processo $processo): array {
                $vinculo = $processo->vinculoDeOrigem?->tipo;

                $abas = ['processos'];

                if ($vinculo === TipoVinculoProcesso::Recurso) {
                    $abas[] = 'recursos';
                }

                if ($vinculo === TipoVinculoProcesso::Desdobramento) {
                    $abas[] = 'desdobramentos';
                }

                return $this->linha(
                    abas: $abas,
                    tipo: $vinculo?->rotulo() ?? 'Processo',
                    titulo: $processo->tipo_acao ?: ($processo->numeroCnjFormatado() ?? 'Extrajudicial'),
                    cliente: $this->nomesDosContatos($processo->contatos),
                    detalhe: $processo->numeroCnjFormatado(),
                    situacao: $processo->situacao?->rotulo(),
                    url: route('processos.show', $processo),
                );
            });
    }

    /**
     * Pastas principais e anteriores de clientes e processos (as subpastas de
     * documentos, financeiro, contratos e tarefas não entram).
     *
     * @return Collection<int, Linha>
     */
    private function pastas(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Clientes)) {
            return collect();
        }

        $padrao = $this->padraoLike($termo);

        return PastaOneDrive::query()
            ->whereIn('tipo', [PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR])
            ->where(function (Builder $consulta) use ($padrao, $termo): void {
                $consulta->where('nome', 'like', $padrao)
                    ->orWhereHasMorph('referencia', ['contato'], fn (Builder $contato) => $contato->pesquisar($termo))
                    ->orWhereHasMorph('referencia', ['processo'], fn (Builder $processo) => $processo->whereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)));
            })
            ->where(function (Builder $consulta): void {
                $consulta->where('referencia_type', 'contato')
                    ->orWhereHasMorph('referencia', ['processo'], fn (Builder $processo) => $processo->visiveisPara($this->usuario));
            })
            ->with(['referencia' => fn (MorphTo $referencia) => $referencia->morphWith([Processo::class => ['contatos']])])
            ->orderBy('nome')->limit($limite)->get()
            ->map(function (PastaOneDrive $pasta): array {
                $referencia = $pasta->referencia;

                return $this->linha(
                    abas: ['pastas'],
                    tipo: 'Pasta',
                    titulo: $pasta->nome,
                    cliente: $referencia instanceof Contato
                        ? $referencia->nome
                        : $this->nomesDosContatos($referencia instanceof Processo ? $referencia->contatos : null),
                    detalhe: $pasta->tipo === PastaOneDrive::PRINCIPAL ? 'Atual' : 'Anterior',
                    url: $this->urlDaPastaEmArquivos($pasta, $referencia),
                );
            });
    }

    /**
     * Abre a pasta dentro do Holocron (Arquivos), selecionada, sem sair para o OneDrive.
     */
    private function urlDaPastaEmArquivos(PastaOneDrive $pasta, mixed $referencia): string
    {
        if ($referencia instanceof Contato) {
            return route('arquivos.index', ['contato' => $referencia->codigo_publico, 'pasta' => $pasta->item_id]);
        }

        if ($referencia instanceof Processo) {
            return route('arquivos.index', ['processo' => $referencia->codigo_publico, 'pasta' => $pasta->item_id]);
        }

        return '#';
    }

    /**
     * @return Collection<int, Linha>
     */
    private function prazos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::PrazosAudiencias)) {
            return collect();
        }

        $padrao = $this->padraoLike($termo);

        return Prazo::query()->visiveisPara($this->usuario)
            ->where(function (Builder $consulta) use ($padrao, $termo): void {
                $consulta->where('descricao', 'like', $padrao)
                    ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));
            })
            ->with('processo.contatos')
            ->orderBy('data_fim')->limit($limite)->get()
            ->map(fn (Prazo $prazo): array => $this->linha(
                abas: ['prazos'],
                tipo: 'Prazo',
                titulo: (string) $prazo->descricao,
                cliente: $this->nomesDosContatos($prazo->processo?->contatos),
                detalhe: $prazo->data_fim?->format('d/m/Y'),
                url: route('prazos.show', $prazo),
            ));
    }

    /**
     * @return Collection<int, Linha>
     */
    private function audiencias(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::PrazosAudiencias)) {
            return collect();
        }

        $padrao = $this->padraoLike($termo);
        $digitos = NormalizadorBusca::digitosDoNumero($termo);

        return Audiencia::query()->visiveisPara($this->usuario)
            ->where(function (Builder $consulta) use ($padrao, $termo, $digitos): void {
                $consulta->where('orgao', 'like', $padrao)
                    ->orWhere('local', 'like', $padrao)
                    ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                    ->orWhereHas('caso.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                if (strlen($digitos) >= 3) {
                    $consulta->orWhereHas('processo', fn (Builder $processo) => $processo->where('numero_cnj', 'like', "%{$digitos}%"));
                }
            })
            ->with(['processo.contatos', 'caso.contatos'])
            ->orderBy('data_hora')->limit($limite)->get()
            ->map(fn (Audiencia $audiencia): array => $this->linha(
                abas: ['audiencias'],
                tipo: 'Audiência',
                titulo: $audiencia->tipo?->rotulo() ?? 'Audiência',
                cliente: $this->nomesDosContatos($audiencia->processo?->contatos ?? $audiencia->caso?->contatos),
                detalhe: $audiencia->data_hora?->format('d/m/Y H:i'),
                situacao: $audiencia->situacao?->rotulo(),
                url: route('audiencias.show', $audiencia),
            ));
    }

    /**
     * @return Collection<int, Linha>
     */
    private function eventos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Agenda)) {
            return collect();
        }

        return Evento::query()->visiveisPara($this->usuario)
            ->where(fn (Builder $consulta) => $consulta->pesquisar($termo)
                ->orWhereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                ->orWhereHas('caso.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                ->orWhereHas('atendimento.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)))
            ->with(['processo.contatos', 'caso.contatos', 'atendimento.contatos'])
            ->orderBy('inicio')->limit($limite)->get()
            ->map(fn (Evento $evento): array => $this->linha(
                abas: ['eventos'],
                tipo: 'Evento',
                titulo: (string) $evento->titulo,
                cliente: $this->nomesDosContatos($evento->processo?->contatos ?? $evento->caso?->contatos ?? $evento->atendimento?->contatos),
                detalhe: $evento->inicio?->format('d/m/Y H:i'),
                situacao: $evento->situacao?->rotulo(),
                url: route('eventos.show', $evento),
            ));
    }

    /**
     * @return Collection<int, Linha>
     */
    private function atendimentos(string $termo, int $limite): Collection
    {
        if (! $this->pode(Modulo::Atendimento)) {
            return collect();
        }

        return Atendimento::query()
            ->where(fn (Builder $consulta) => $consulta->pesquisar($termo)
                ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo)))
            ->with('contatos')
            ->latest('realizado_em')->limit($limite)->get()
            ->map(fn (Atendimento $atendimento): array => $this->linha(
                abas: ['atendimentos'],
                tipo: 'Atendimento',
                titulo: Str::limit((string) $atendimento->descricao, 80),
                cliente: $this->nomesDosContatos($atendimento->contatos),
                detalhe: $atendimento->realizado_em?->format('d/m/Y'),
                situacao: $atendimento->resultado?->rotulo(),
                url: route('atendimentos.show', $atendimento),
            ));
    }

    private function pode(Modulo $modulo): bool
    {
        return Gate::forUser($this->usuario)->allows($modulo->value.'.acessar');
    }

    private function padraoLike(string $termo): string
    {
        return '%'.addcslashes($termo, '%_\\').'%';
    }

    /**
     * @param  iterable<Contato>|null  $contatos
     */
    private function nomesDosContatos(?iterable $contatos): string
    {
        $nomes = collect($contatos ?? [])->pluck('nome')->filter()->unique()->values();

        return $nomes->isEmpty() ? '—' : $nomes->implode(', ');
    }

    /**
     * @param  list<string>  $abas
     * @return Linha
     */
    private function linha(array $abas, string $tipo, string $titulo, string $url, string $cliente = '—', ?string $detalhe = null, ?string $situacao = null): array
    {
        return compact('abas', 'tipo', 'titulo', 'cliente', 'detalhe', 'situacao', 'url');
    }
}
