<?php

namespace App\Support;

use App\Models\Audiencia;
use App\Models\Evento;
use App\Models\Publicacao;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;

/**
 * Resumos por e-mail (cópia para os e-mails pessoais), uma mensagem por período:
 * - fim do dia (18h): agenda e audiências de amanhã, e tarefas designadas ainda não enviadas;
 * - manhã (07h): tarefas designadas ainda não enviadas (criadas depois das 18h) e as publicações do dia.
 * Mensagens internas, menções e demais notificações não geram e-mail.
 *
 * Cada item é montado com os dados da seção (etiquetas como {hora} e {titulo}) e o formato escolhido.
 */
final class ResumoEmail
{
    public const FIM_DO_DIA = 'fim-do-dia';

    public const MANHA = 'manha';

    /**
     * Etiquetas disponíveis em cada seção, com a finalidade de cada uma.
     *
     * @var array<string, array<string, string>>
     */
    public const ETIQUETAS = [
        'agenda' => [
            '{agenda.hora}' => 'Horário do evento (HH:MM)',
            '{agenda.titulo}' => 'Título do evento',
            '{agenda.data}' => 'Data do evento (dd/mm/aaaa)',
        ],
        'audiencias' => [
            '{audiencias.hora}' => 'Horário da audiência (HH:MM)',
            '{audiencias.tipo}' => 'Tipo da audiência (ex.: conciliação, instrução)',
            '{audiencias.local}' => 'Local da audiência (ou "sem local")',
            '{audiencias.data}' => 'Data da audiência (dd/mm/aaaa)',
        ],
        'tarefas' => [
            '{tarefas.titulo}' => 'Título da tarefa designada',
        ],
        'publicacoes' => [
            '{publicacoes.texto}' => 'Texto da publicação, completo',
        ],
    ];

    /**
     * Formato padrão de cada item, por seção.
     *
     * @var array<string, string>
     */
    public const FORMATOS_PADRAO = [
        'agenda' => '{agenda.hora} · {agenda.titulo}',
        'audiencias' => '{audiencias.hora} · {audiencias.tipo} · {audiencias.local}',
        'tarefas' => '{tarefas.titulo}',
        'publicacoes' => '{publicacoes.texto}',
    ];

    /**
     * Seções do resumo para o usuário, cada uma com um título e os itens (já formatados).
     *
     * @param  ?list<string>  $escolhidas
     * @param  array<string, string>  $rotulos  Título personalizado por seção
     * @param  array<string, string>  $formatos  Formato personalizado do item, por seção
     * @return list<array{titulo: string, itens: list<string>}>
     */
    public static function secoes(User $usuario, string $periodo, ?array $escolhidas = null, array $rotulos = [], array $formatos = [], array $separadores = []): array
    {
        $formatos = array_merge(self::FORMATOS_PADRAO, $formatos);
        $secoes = [];

        if ($periodo === self::FIM_DO_DIA) {
            $amanha = now()->addDay()->startOfDay();
            $secoes['agenda'] = ['titulo' => 'Agenda de amanhã', 'dados' => self::eventosDo($usuario, $amanha)];
            $secoes['audiencias'] = ['titulo' => 'Audiências de amanhã', 'dados' => self::audienciasDo($usuario, $amanha)];
            $secoes['tarefas'] = ['titulo' => 'Tarefas designadas', 'dados' => self::tarefasPendentes($usuario)];
        } else {
            $secoes['tarefas'] = ['titulo' => 'Tarefas designadas', 'dados' => self::tarefasPendentes($usuario)];
            $secoes['publicacoes'] = ['titulo' => 'Publicações do dia', 'dados' => self::publicacoesDoDia()];
        }

        if ($escolhidas !== null) {
            $secoes = array_intersect_key($secoes, array_flip($escolhidas));
        }

        $resultado = [];

        foreach ($secoes as $chave => $secao) {
            $itens = array_map(fn (array $valores): string => self::formatar($formatos[$chave], $valores, $chave), $secao['dados']);

            if ($itens === []) {
                continue;
            }

            $resultado[] = ['titulo' => $rotulos[$chave] ?? $secao['titulo'], 'itens' => $itens, 'separador' => (bool) ($separadores[$chave] ?? false)];
        }

        return $resultado;
    }

    /**
     * Troca as etiquetas da seção pelos valores do item. Etiqueta sem valor vira vazio, e etiqueta de
     * outra seção é apagada. Etiquetas antigas ({hora}) são convertidas para a seção atual ({agenda.hora}).
     *
     * @param  array<string, string>  $valores
     */
    public static function formatar(string $formato, array $valores, string $secao): string
    {
        $trocas = [];

        foreach (array_keys(self::ETIQUETAS[$secao] ?? []) as $etiqueta) {
            $trocas[$etiqueta] = (string) ($valores[substr(trim($etiqueta, '{}'), strlen($secao) + 1)] ?? '');
        }

        foreach (array_keys(self::ETIQUETAS[$secao] ?? []) as $etiqueta) {
            $antiga = '{'.substr(trim($etiqueta, '{}'), strlen($secao) + 1).'}';
            $formato = str_replace($antiga, $etiqueta, $formato);
        }

        $semOutras = preg_replace('/\{[a-z]+\.[a-z]+\}/', '', strtr($formato, $trocas)) ?? '';

        return trim(preg_replace('/\s{2,}/', ' ', $semOutras) ?? '');
    }

    /**
     * Bloco HTML das seções (títulos e itens escapados), para o marcador {resumo} do texto.
     *
     * @param  list<array{titulo: string, itens: list<string>}>  $secoes
     */
    public static function htmlDasSecoes(array $secoes): string
    {
        if ($secoes === []) {
            return '<p>Nada pendente para este resumo.</p>';
        }

        return collect($secoes)->map(function (array $secao): string {
            if ($secao['separador'] ?? false) {
                $itens = collect($secao['itens'])->map(fn (string $item): string => '<p style="margin: 0 0 8px">'.e($item).'</p>')->implode('<hr style="border: 0; border-top: 1px solid #e5e5df; margin: 8px 0">');

                return '<h3>'.e($secao['titulo']).'</h3>'.$itens;
            }

            $itens = collect($secao['itens'])->map(fn (string $item): string => '<li>'.e($item).'</li>')->implode('');

            return '<h3>'.e($secao['titulo']).'</h3><ul>'.$itens.'</ul>';
        })->implode('');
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
     * @return list<array<string, string>>
     */
    private static function eventosDo(User $usuario, Carbon $dia): array
    {
        return Evento::query()
            ->whereHas('responsaveis', fn ($q) => $q->whereKey($usuario->id))
            ->whereDate('inicio', $dia)
            ->orderBy('inicio')
            ->get()
            ->map(fn (Evento $e): array => [
                'hora' => $e->inicio->format('H:i'),
                'titulo' => (string) $e->titulo,
                'data' => $e->inicio->format('d/m/Y'),
            ])
            ->all();
    }

    /**
     * @return list<array<string, string>>
     */
    private static function audienciasDo(User $usuario, Carbon $dia): array
    {
        return Audiencia::query()
            ->whereHas('responsaveis', fn ($q) => $q->whereKey($usuario->id))
            ->whereDate('data_hora', $dia)
            ->orderBy('data_hora')
            ->get()
            ->map(fn (Audiencia $a): array => [
                'hora' => $a->data_hora->format('H:i'),
                'tipo' => $a->tipo->rotulo(),
                'local' => $a->local ?: 'sem local',
                'data' => $a->data_hora->format('d/m/Y'),
            ])
            ->all();
    }

    /**
     * @return list<array<string, string>>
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
            ->map(fn (DatabaseNotification $n): array => ['titulo' => (string) ($n->data['titulo'] ?? 'Tarefa designada')])
            ->all();
    }

    /**
     * @return list<array<string, string>>
     */
    private static function publicacoesDoDia(): array
    {
        return Publicacao::query()
            ->whereDate('coletado_em', today())
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(fn (Publicacao $p): array => ['texto' => ConteudoPublicacao::texto((string) $p->conteudo)])
            ->all();
    }
}
