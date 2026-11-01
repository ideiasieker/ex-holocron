<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\GatilhoWorkflow;
use App\Enums\OrigemTarefa;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Etiqueta;
use App\Models\ListaTarefa;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\TarefaComentario;
use App\Models\User;
use App\Notifications\TarefaAguardandoConferencia;
use App\Support\Avisos;
use App\Support\AvisosAgenda;
use App\Support\Gatilhos;
use App\Support\Mencoes;
use App\Support\NormalizadorBusca;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use LogicException;

/**
 * Ciclo da tarefa (D06, D44; núcleo D-44, D-52, D-53; especificação 7.4):
 *
 * pendente → em andamento → feita (responsável) → concluída (Administrador
 * ou Advogado Principal). Feita volta a pendente por qualquer envolvido.
 * Concluída só é reaberta por Administrador ou Advogado Principal, com motivo.
 * Cancelamento por quem criou, Administrador ou Advogado Principal, com motivo.
 */
class Tarefas
{
    /**
     * Prazo da tarefa Inicial, em dias corridos (núcleo D-88).
     */
    public const DIAS_TAREFA_INICIAL = 15;

    public function __construct(private Auditoria $auditoria) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     */
    public function criar(array $dados, array $responsaveis, User $autor): Tarefa
    {
        if ($responsaveis === []) {
            throw new LogicException('A tarefa precisa de pelo menos um responsável (núcleo D-42).');
        }

        return DB::transaction(function () use ($dados, $responsaveis, $autor): Tarefa {
            $tarefa = Tarefa::create([
                'origem' => OrigemTarefa::Manual,
                ...$dados,
                'situacao' => SituacaoTarefa::Pendente,
                'criado_por' => $autor->id,
            ]);

            $tarefa->responsaveis()->sync($responsaveis);
            Etiqueta::marcarRecebida($tarefa, $autor);
            AvisosAgenda::designarTarefa($tarefa, $responsaveis, $autor);

            return $tarefa;
        });
    }

    /**
     * Tarefa "Inicial" do caso: prioridade alta, lista "Iniciais", 15 dias
     * corridos, única, com todos os
     * responsáveis (núcleo D-87 a D-89).
     *
     * @param  list<int>  $responsaveis
     */
    public function criarTarefaInicial(Caso $caso, array $responsaveis, User $autor): Tarefa
    {
        return $this->criar([
            'descricao' => 'Inicial',
            'detalhes' => $caso->descricao,
            'data' => today()->addDays(self::DIAS_TAREFA_INICIAL),
            'lista_id' => $this->listaPadrao('Iniciais')->id,
            'prioridade' => PrioridadeTarefa::Alta,
            'origem' => OrigemTarefa::Inicial,
            'caso_id' => $caso->id,
        ], $responsaveis, $autor);
    }

    public function iniciar(Tarefa $tarefa, User $usuario): Tarefa
    {
        $this->exigirSituacao($tarefa, [SituacaoTarefa::Pendente]);
        $this->exigirResponsavel($tarefa, $usuario);

        $tarefa->update(['situacao' => SituacaoTarefa::EmAndamento]);

        return $tarefa;
    }

    /**
     * Marcar como feita é do responsável e avisa quem confere (núcleo D-44, D-53).
     */
    public function marcarFeita(Tarefa $tarefa, User $usuario): Tarefa
    {
        $this->exigirSituacao($tarefa, [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento]);
        $this->exigirResponsavel($tarefa, $usuario);

        $tarefa->update([
            'situacao' => SituacaoTarefa::Feita,
            'feita_por' => $usuario->id,
            'feita_em' => now(),
        ]);

        Notification::send(
            User::query()
                ->where('ativo', true)
                ->whereIn('perfil', [Perfil::Administrador, Perfil::AdvogadoPrincipal])
                ->whereKeyNot($usuario->id)
                ->get(),
            new TarefaAguardandoConferencia($tarefa, $usuario),
        );

        return $tarefa;
    }

    /**
     * Tarefa feita volta a pendente por qualquer envolvido (especificação 7.4).
     */
    public function voltarParaPendente(Tarefa $tarefa, User $usuario): Tarefa
    {
        $this->exigirSituacao($tarefa, [SituacaoTarefa::Feita]);

        $envolvido = $tarefa->temResponsavel($usuario)
            || $tarefa->criado_por === $usuario->id
            || $this->confere($usuario);

        if (! $envolvido) {
            throw new AuthorizationException('Só quem está envolvido na tarefa pode reabri-la.');
        }

        $tarefa->update(['situacao' => SituacaoTarefa::Pendente, 'feita_por' => null, 'feita_em' => null]);

        return $tarefa;
    }

    /**
     * Conclusão definitiva, só por Administrador ou Advogado Principal. A
     * primeira conclusão encerra a conferência para os demais (núcleo D-53).
     */
    public function concluir(Tarefa $tarefa, User $usuario): Tarefa
    {
        $this->exigirConferente($usuario);

        return DB::transaction(function () use ($tarefa, $usuario): Tarefa {
            $atual = Tarefa::query()->lockForUpdate()->findOrFail($tarefa->id);

            if ($atual->situacao === SituacaoTarefa::Concluida) {
                throw new LogicException("Tarefa já concluída por {$atual->concluidaPor?->name} em {$atual->concluida_em?->format('d/m/Y H:i')}.");
            }

            $this->exigirSituacao($atual, [SituacaoTarefa::Feita]);

            $atual->update([
                'situacao' => SituacaoTarefa::Concluida,
                'concluida_por' => $usuario->id,
                'concluida_em' => now(),
            ]);

            Gatilhos::disparar(GatilhoWorkflow::TarefaConcluida, [
                'tarefa_id' => $atual->id,
                'processo_id' => $atual->processo_id,
                'caso_id' => $atual->caso_id,
                'atendimento_id' => $atual->atendimento_id,
            ]);

            return $atual;
        });
    }

    /**
     * Reabrir tarefa concluída: só Administrador ou Advogado Principal, com
     * motivo, registrado na auditoria (D44).
     */
    public function reabrir(Tarefa $tarefa, User $usuario, string $motivo): Tarefa
    {
        $this->exigirConferente($usuario);
        $this->exigirSituacao($tarefa, [SituacaoTarefa::Concluida]);
        $this->exigirMotivo($motivo, 'reabrir a tarefa');

        $tarefa->update([
            'situacao' => SituacaoTarefa::Pendente,
            'feita_por' => null,
            'feita_em' => null,
            'concluida_por' => null,
            'concluida_em' => null,
        ]);

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: 'tarefas',
            entidadeId: $tarefa->id,
            entidadeCodigoPublico: $tarefa->codigo_publico,
            dadosDepois: ['tarefa' => 'reaberta', 'motivo' => $motivo],
        );

        return $tarefa;
    }

    /**
     * Cancelar é evento de negócio, não exclusão (D06; núcleo D-52).
     */
    public function cancelar(Tarefa $tarefa, User $usuario, string $motivo): Tarefa
    {
        $this->exigirSituacao($tarefa, [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento, SituacaoTarefa::Feita]);
        $this->exigirMotivo($motivo, 'cancelar a tarefa');

        if ($tarefa->criado_por !== $usuario->id && ! $this->confere($usuario)) {
            throw new AuthorizationException('Só quem criou a tarefa, o Administrador ou o Advogado Principal cancela (núcleo D-52).');
        }

        $tarefa->update([
            'situacao' => SituacaoTarefa::Cancelada,
            'cancelada_por' => $usuario->id,
            'cancelada_em' => now(),
            'motivo_cancelamento' => $motivo,
        ]);

        return $tarefa;
    }

    /**
     * Tarefa sugerida ao salvar o atendimento, criada só se o usuário
     * confirmar (núcleo D-81). Fica na lista "Atendimentos".
     *
     * @param  list<int>  $responsaveis
     */
    public function criarTarefaDoAtendimento(Atendimento $atendimento, string $descricao, CarbonInterface $data, array $responsaveis, User $autor, ?string $detalhes = null): Tarefa
    {
        return $this->criar([
            'descricao' => $descricao,
            'detalhes' => $detalhes,
            'data' => $data->toDateString(),
            'lista_id' => $this->listaPadrao('Atendimentos')->id,
            'prioridade' => PrioridadeTarefa::Media,
            'atendimento_id' => $atendimento->id,
        ], $responsaveis, $autor);
    }

    /**
     * Tarefa criada ao tratar uma publicação (núcleo D-105). Fica na lista
     * "Publicações", ligada ao processo.
     *
     * @param  list<int>  $responsaveis
     */
    public function criarTarefaDaPublicacao(Publicacao $publicacao, string $descricao, CarbonInterface $data, array $responsaveis, User $autor, ?string $detalhes = null): Tarefa
    {
        return $this->criar([
            'descricao' => $descricao,
            'detalhes' => $detalhes,
            'data' => $data->toDateString(),
            'lista_id' => $this->listaPadrao('Publicações')->id,
            'prioridade' => PrioridadeTarefa::Media,
            'processo_id' => $publicacao->processo_id,
        ], $responsaveis, $autor);
    }

    /**
     * Tarefa escolhida entre as sugeridas para a audiência (núcleo D-16).
     * Fica na lista "Audiências", ligada ao processo ou caso da audiência.
     *
     * @param  list<int>  $responsaveis
     */
    public function criarTarefaDaAudiencia(Audiencia $audiencia, string $descricao, CarbonInterface $data, PrioridadeTarefa $prioridade, ?string $detalhes, array $responsaveis, User $autor): Tarefa
    {
        return $this->criar([
            'descricao' => $descricao,
            'detalhes' => $detalhes,
            'data' => $data->toDateString(),
            'lista_id' => $this->listaPadrao('Audiências')->id,
            'prioridade' => $prioridade,
            'processo_id' => $audiencia->processo_id,
            'caso_id' => $audiencia->processo_id === null ? $audiencia->caso_id : null,
        ], $responsaveis, $autor);
    }

    /**
     * Edição: concluída ou cancelada não muda (reabra antes, D44).
     *
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     */
    public function atualizar(Tarefa $tarefa, array $dados, array $responsaveis): Tarefa
    {
        if ($tarefa->encerrada()) {
            throw new LogicException('Tarefa concluída ou cancelada não é editada.');
        }

        if ($responsaveis === []) {
            throw new LogicException('A tarefa precisa de pelo menos um responsável (núcleo D-42).');
        }

        $anteriores = $tarefa->responsaveis()->pluck('users.id')->map(fn ($id): int => (int) $id)->all();

        return DB::transaction(function () use ($tarefa, $dados, $responsaveis, $anteriores): Tarefa {
            $tarefa->update($dados);
            $tarefa->responsaveis()->sync($responsaveis);

            if ($autorAtual = auth()->user()) {
                Etiqueta::marcarRecebida($tarefa, $autorAtual);
                AvisosAgenda::designarTarefa($tarefa, array_values(array_diff($responsaveis, $anteriores)), $autorAtual);
            }

            return $tarefa;
        });
    }

    /**
     * Lista de tarefas é agrupador livre criado pelo usuário (núcleo D-49).
     */
    public function listaChamada(string $nome, User $autor): ListaTarefa
    {
        $nome = trim($nome);

        $lista = ListaTarefa::withTrashed()->firstOrCreate(
            ['nome_busca' => NormalizadorBusca::normalizar($nome)],
            ['nome' => $nome, 'criado_por' => $autor->id],
        );

        // Restaurar é só do administrador: lista excluída não volta por aqui.
        if ($lista->trashed()) {
            throw new LogicException("A lista \"{$lista->nome}\" foi excluída. Peça ao administrador para restaurá-la, ou use outro nome.");
        }

        return $lista;
    }

    /**
     * Comentário em thread: responde a um comentário da mesma tarefa (especificação 8.1).
     */
    public function comentar(Tarefa $tarefa, User $autor, string $texto, ?int $respostaA = null): TarefaComentario
    {
        if ($respostaA !== null && ! $tarefa->comentarios()->whereKey($respostaA)->exists()) {
            throw new LogicException('Esse comentário não é desta tarefa.');
        }

        $mencionados = Mencoes::extrair($texto);

        $comentario = $tarefa->comentarios()->create([
            'autor_id' => $autor->id,
            'texto' => trim($texto),
            'mencionados' => $mencionados ?: null,
            'resposta_a_id' => $respostaA,
        ]);

        // Quem foi mencionado (e vê a tarefa) recebe um aviso com o link.
        $avisar = User::query()->whereIn('id', $mencionados)->whereKeyNot($autor->id)->where('ativo', true)->get()
            ->filter(fn (User $usuario): bool => $tarefa->visivelPara($usuario));

        foreach ($avisar as $usuario) {
            Avisos::paraUsuario($usuario, 'mencao', "{$autor->name} mencionou você", '"'.Str::limit($tarefa->descricao, 80).'": '.Str::limit(trim($texto), 200), [
                'tarefa_id' => $tarefa->id,
                'url' => route('tarefas.show', $tarefa).'#comentario-'.$comentario->id,
            ]);
        }

        return $comentario;
    }

    private function listaPadrao(string $nome): ListaTarefa
    {
        return ListaTarefa::withTrashed()->firstOrCreate(
            ['nome_busca' => NormalizadorBusca::normalizar($nome)],
            ['nome' => $nome],
        );
    }

    private function confere(User $usuario): bool
    {
        return Gate::forUser($usuario)->allows('conferir-tarefas');
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirConferente(User $usuario): void
    {
        if (! $this->confere($usuario)) {
            throw new AuthorizationException('Só Administrador ou Advogado Principal conclui ou reabre tarefa (núcleo D-44).');
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirResponsavel(Tarefa $tarefa, User $usuario): void
    {
        if (! $tarefa->temResponsavel($usuario)) {
            throw new AuthorizationException('Só um responsável pela tarefa faz este passo (núcleo D-44).');
        }
    }

    /**
     * @param  list<SituacaoTarefa>  $permitidas
     */
    private function exigirSituacao(Tarefa $tarefa, array $permitidas): void
    {
        if (! in_array($tarefa->situacao, $permitidas, true)) {
            throw new LogicException("Não é possível fazer isso com uma tarefa {$tarefa->situacao->rotulo()}.");
        }
    }

    private function exigirMotivo(string $motivo, string $acao): void
    {
        if (trim($motivo) === '') {
            throw new LogicException("Informe o motivo para {$acao}.");
        }
    }
}
