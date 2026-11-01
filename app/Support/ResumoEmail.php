<?php

namespace App\Support;

use App\Models\Audiencia;
use App\Models\Evento;
use App\Models\Publicacao;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Resumos por e-mail (cópia para os e-mails pessoais), uma mensagem por período:
 * - fim do dia (18h): agenda e audiências de amanhã, e tarefas designadas ainda não enviadas;
 * - manhã (07h): tarefas designadas ainda não enviadas (criadas depois das 18h) e as publicações do dia.
 * Mensagens internas, menções e demais notificações não geram e-mail.
 */
final class ResumoEmail
{
    public const FIM_DO_DIA = 'fim-do-dia';

    public const MANHA = 'manha';

    /**
     * Seções do resumo para o usuário, cada uma com um título e os itens.
     *
     * @return list<array{titulo: string, itens: list<string>}>
     */
    public static function secoes(User $usuario, string $periodo): array
    {
        $secoes = [];

        if ($periodo === self::FIM_DO_DIA) {
            $amanha = now()->addDay()->startOfDay();
            $secoes[] = ['titulo' => 'Agenda de amanhã', 'itens' => self::eventosDo($usuario, $amanha)];
            $secoes[] = ['titulo' => 'Audiências de amanhã', 'itens' => self::audienciasDo($usuario, $amanha)];
            $secoes[] = ['titulo' => 'Tarefas designadas', 'itens' => self::tarefasPendentes($usuario)];
        } else {
            $secoes[] = ['titulo' => 'Tarefas designadas', 'itens' => self::tarefasPendentes($usuario)];
            $secoes[] = ['titulo' => 'Publicações do dia', 'itens' => self::publicacoesDoDia()];
        }

        return array_values(array_filter($secoes, fn (array $secao): bool => $secao['itens'] !== []));
    }

    /**
     * Marca como enviadas as tarefas designadas incluídas no resumo, para não repetir.
     */
    public static function marcarTarefasEnviadas(User $usuario): void
    {
        DatabaseNotification::query()
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('notifiable_id', $usuario->id)
            ->where('type', Aviso::class)
            ->whereNull('data->copia_enviada_em')
            ->where('data->tipo', 'tarefa_designada')
            ->get()
            ->each(function (DatabaseNotification $n): void {
                $n->data = [...($n->data ?? []), 'copia_enviada_em' => now()->toDateTimeString()];
                $n->save();
            });
    }

    /**
     * @return list<string>
     */
    private static function eventosDo(User $usuario, Carbon $dia): array
    {
        return Evento::query()
            ->whereHas('responsaveis', fn ($q) => $q->whereKey($usuario->id))
            ->whereDate('inicio', $dia)
            ->orderBy('inicio')
            ->get()
            ->map(fn (Evento $e): string => $e->inicio->format('H:i').' · '.Str::limit((string) $e->titulo, 100))
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function audienciasDo(User $usuario, Carbon $dia): array
    {
        return Audiencia::query()
            ->whereHas('responsaveis', fn ($q) => $q->whereKey($usuario->id))
            ->whereDate('data_hora', $dia)
            ->orderBy('data_hora')
            ->get()
            ->map(fn (Audiencia $a): string => $a->data_hora->format('H:i').' · '.$a->tipo->rotulo().' · '.($a->local ?: 'sem local'))
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function tarefasPendentes(User $usuario): array
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('notifiable_id', $usuario->id)
            ->where('type', Aviso::class)
            ->whereNull('data->copia_enviada_em')
            ->where('data->tipo', 'tarefa_designada')
            ->orderBy('created_at')
            ->get()
            ->map(fn (DatabaseNotification $n): string => (string) ($n->data['titulo'] ?? 'Tarefa designada'))
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function publicacoesDoDia(): array
    {
        return Publicacao::query()
            ->whereDate('coletado_em', today())
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(fn (Publicacao $p): string => Str::limit(ConteudoPublicacao::texto((string) $p->conteudo), 140))
            ->all();
    }
}
