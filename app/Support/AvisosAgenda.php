<?php

namespace App\Support;

use App\Models\Audiencia;
use App\Models\Evento;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Avisos de tarefas, audiências, eventos e publicações que vão para a cópia por e-mail.
 * Mensagens internas e marcações não geram cópia por e-mail (regra do escritório).
 */
final class AvisosAgenda
{
    /**
     * Só estes tipos de aviso são copiados por e-mail para os pessoais do usuário.
     *
     * @var list<string>
     */
    public const TIPOS_COM_COPIA = ['tarefa_designada', 'audiencia_criada', 'audiencia_alterada', 'evento_criado', 'evento_alterado', 'publicacoes_dia'];

    /**
     * Avisa os usuários que acabaram de ser designados para a tarefa (exceto quem designou).
     *
     * @param  list<int>  $novos
     */
    public static function designarTarefa(Tarefa $tarefa, array $novos, User $autor): void
    {
        $usuarios = User::query()->whereIn('id', array_diff($novos, [$autor->id]))->where('ativo', true)->get();

        foreach ($usuarios as $usuario) {
            Avisos::paraUsuario($usuario, 'tarefa_designada', 'Tarefa designada: '.Str::limit((string) $tarefa->descricao, 80), 'Você foi designado para esta tarefa.', [
                'link' => route('tarefas.show', $tarefa),
            ]);
        }
    }

    /**
     * Avisa os responsáveis de uma audiência ou evento criado ou alterado.
     */
    public static function agenda(Audiencia|Evento $registro, bool $criado, User $autor): void
    {
        $tipo = ($registro instanceof Audiencia ? 'audiencia' : 'evento').'_'.($criado ? 'criada' : 'alterada');
        $titulo = $registro instanceof Audiencia
            ? 'Audiência '.($criado ? 'marcada' : 'alterada').': '.($registro->data_hora?->format('d/m/Y H:i') ?? '')
            : 'Evento '.($criado ? 'criado' : 'alterado').': '.Str::limit((string) $registro->titulo, 80);

        $usuarios = $registro->responsaveis()->where('ativo', true)->get()->reject(fn (User $u) => $u->id === $autor->id);

        foreach ($usuarios as $usuario) {
            Avisos::paraUsuario($usuario, $tipo, $titulo, 'Verifique a agenda.', ['link' => $registro instanceof Audiencia ? route('audiencias.show', $registro) : route('agenda.index')]);
        }
    }

    /**
     * Resumo diário das publicações de hoje, uma mensagem por usuário que recebe cópia.
     */
    public static function resumoDePublicacoes(): int
    {
        $hoje = now()->startOfDay();
        $total = Publicacao::query()->whereDate('coletado_em', $hoje)->count();

        if ($total === 0) {
            return 0;
        }

        $titulos = Publicacao::query()->whereDate('coletado_em', $hoje)->orderBy('id')->limit(30)->pluck('conteudo')
            ->map(fn ($c) => Str::limit(ConteudoPublicacao::texto((string) $c), 120))->implode("\n- ");

        $destinatarios = User::query()->where('ativo', true)->whereHas('emailsAdicionais', fn ($q) => $q->where('receber_copia', true))->get();

        foreach ($destinatarios as $usuario) {
            Avisos::paraUsuario($usuario, 'publicacoes_dia', "Publicações de hoje: {$total}", "- {$titulos}", ['link' => route('publicacoes.index')]);
        }

        return $destinatarios->count();
    }
}
