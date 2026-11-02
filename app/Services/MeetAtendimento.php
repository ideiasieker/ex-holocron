<?php

namespace App\Services;

use App\Enums\ModalidadeAtendimento;
use App\Models\Atendimento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cria a reunião no Google Meet de um atendimento virtual e grava o link no atendimento.
 * Convida somente os responsáveis internos. Convites a clientes não são enviados automaticamente.
 */
class MeetAtendimento
{
    private const DURACAO_MINUTOS = 60;

    public function __construct(private GoogleWorkspace $google) {}

    public function criarPara(Atendimento $atendimento): string
    {
        if ($atendimento->modalidade !== ModalidadeAtendimento::Virtual) {
            throw new RuntimeException('O link do Meet só é criado para atendimentos virtuais.');
        }

        if (blank($atendimento->realizado_em)) {
            throw new RuntimeException('Informe a data e hora do atendimento antes de criar o link do Meet.');
        }

        $inicio = Carbon::parse($atendimento->realizado_em);
        $convidados = $atendimento->responsaveis()->whereNotNull('email')->pluck('email')->all();

        $link = $this->google->criarReuniao(
            'Atendimento: '.Str::limit((string) $atendimento->contatos()->first()?->nome, 60, ''),
            $inicio,
            $inicio->copy()->addMinutes(self::DURACAO_MINUTOS),
            $convidados,
            'Reunião criada pelo Holocron a partir do atendimento.',
        );

        if (blank($link)) {
            throw new RuntimeException('O Google não devolveu o link do Meet.');
        }

        $atendimento->update(['link_meet' => $link]);

        return $link;
    }

    /**
     * Procura a gravação da reunião do atendimento no Google e grava o link no atendimento.
     * Devolve o link encontrado, ou null se ainda não há gravação.
     */
    public function buscarGravacao(Atendimento $atendimento): ?string
    {
        if (blank($atendimento->link_meet) || filled($atendimento->link_gravacao)) {
            return null;
        }

        $link = $this->google->gravacaoDaReuniao($atendimento->link_meet);

        if ($link !== null) {
            $atendimento->update(['link_gravacao' => $link]);
        }

        return $link;
    }
}
