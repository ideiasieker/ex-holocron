<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Mail\CopiaNotificacao;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\LembreteEnviado;
use App\Models\User;
use App\Notifications\Aviso;
use App\Services\Email\EmailTransacional;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lembretes de 24h a clientes externos: audiências, eventos e atendimentos que começam nas próximas 24 horas.
 * Cada lembrete é tratado uma única vez por cliente e por horário do compromisso. Falhas (cliente sem e-mail
 * ou erro de envio) ficam registradas, geram aviso ao responsável e aos administradores, e podem ser reenviadas.
 */
class LembretesClientes
{
    public const JANELA_HORAS = 24;

    public const AVISO_FALHA = 'lembrete_cliente_falhou';

    public function __construct(private EmailTransacional $transacional) {}

    /**
     * Interruptor do envio (LEMBRETES_CLIENTES_ATIVO). Desligado, nada sai por agendamento nem por reenvio.
     */
    public function ativo(): bool
    {
        return (bool) config('services.lembretes_clientes.ativo');
    }

    /**
     * @return int quantidade de lembretes enviados nesta execução
     */
    public function enviar(): int
    {
        if (! $this->ativo() || ! $this->transacional->configurado()) {
            return 0;
        }

        $enviados = 0;

        foreach ($this->compromissos(now(), now()->addHours(self::JANELA_HORAS)) as $compromisso) {
            foreach ($compromisso['contatos'] as $contato) {
                if ($this->jaRegistrado($compromisso, $contato)) {
                    continue;
                }

                $resultado = $this->tentarEnviar($compromisso, $contato);

                if ($resultado === LembreteEnviado::ENVIADO) {
                    $enviados++;
                }

                $this->registrar($compromisso, $contato, $resultado, $this->motivoDe($resultado));
            }
        }

        return $enviados;
    }

    /**
     * Reenvia um lembrete que falhou ou ficou sem e-mail. Atualiza o próprio registro.
     *
     * @return string situação resultante (enviado, falhou ou sem_canal)
     */
    public function reenviar(LembreteEnviado $lembrete): string
    {
        $compromisso = $this->compromissoDe($lembrete->tipo, $lembrete->registro_id);
        $contato = $lembrete->contato;

        if (! $this->ativo() || $compromisso === null || $contato === null || ! $this->transacional->configurado()) {
            return $lembrete->situacao;
        }

        $resultado = $this->tentarEnviar($compromisso, $contato);
        $situacao = Str::before($resultado, '|');

        $lembrete->update([
            'situacao' => $situacao,
            'email' => $contato->emailPrincipal(),
            'motivo' => $this->motivoDe($resultado),
            'enviado_em' => $situacao === LembreteEnviado::ENVIADO ? now() : null,
        ]);

        return $situacao;
    }

    /**
     * Tenta enviar. Devolve "enviado", "sem_canal" ou "falhou|mensagem de erro".
     *
     * @param  array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}  $compromisso
     */
    private function tentarEnviar(array $compromisso, Contato $contato): string
    {
        $email = $contato->emailPrincipal();

        if (! filled($email)) {
            return LembreteEnviado::SEM_CANAL;
        }

        [$endereco, $nome] = $this->transacional->remetente();

        try {
            Mail::mailer($this->transacional->preparar())->to($email)->send(new CopiaNotificacao(
                $this->titulo($compromisso),
                $this->mensagem($compromisso, $contato),
                $compromisso['link'],
                $endereco,
                $nome,
            ));
        } catch (Throwable $erro) {
            Log::warning('Falha ao enviar lembrete a cliente', ['tipo' => $compromisso['tipo'], 'registro_id' => $compromisso['registro_id'], 'erro' => $erro->getMessage()]);

            return LembreteEnviado::FALHOU.'|'.Str::limit($erro->getMessage(), 180, '');
        }

        return LembreteEnviado::ENVIADO;
    }

    private function motivoDe(string $resultado): ?string
    {
        if ($resultado === LembreteEnviado::ENVIADO) {
            return null;
        }

        if ($resultado === LembreteEnviado::SEM_CANAL) {
            return 'Cliente sem e-mail cadastrado.';
        }

        [, $erro] = array_pad(explode('|', $resultado, 2), 2, '');

        return 'Erro no envio: '.($erro !== '' ? $erro : 'falha desconhecida');
    }

    /**
     * @param  array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}  $compromisso
     */
    private function registrar(array $compromisso, Contato $contato, string $resultado, ?string $motivo): void
    {
        $situacao = Str::before($resultado, '|');
        $email = $contato->emailPrincipal();

        LembreteEnviado::query()->create([
            'tipo' => $compromisso['tipo'],
            'registro_id' => $compromisso['registro_id'],
            'contato_id' => $contato->id,
            'inicio_registro' => $compromisso['inicio'],
            'email' => $email,
            'situacao' => $situacao,
            'motivo' => $motivo,
            'enviado_em' => $situacao === LembreteEnviado::ENVIADO ? now() : null,
        ]);

        if ($situacao !== LembreteEnviado::ENVIADO) {
            $this->avisarFalha($compromisso, $contato, $motivo);
        }
    }

    /**
     * @return Collection<int, array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}>
     */
    private function compromissos(Carbon $inicio, Carbon $fim): Collection
    {
        $compromissos = collect();

        Audiencia::query()
            ->whereBetween('data_hora', [$inicio, $fim])
            ->where('situacao', '!=', SituacaoAudiencia::Cancelada->value)
            ->get()
            ->each(function (Audiencia $audiencia) use ($compromissos): void {
                $compromissos->push($this->montarAudiencia($audiencia));
            });

        Evento::query()
            ->whereBetween('inicio', [$inicio, $fim])
            ->where('situacao', '!=', SituacaoEvento::Cancelado->value)
            ->get()
            ->each(function (Evento $evento) use ($compromissos): void {
                $compromissos->push($this->montarEvento($evento));
            });

        return $compromissos;
    }

    /**
     * @return array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}|null
     */
    private function compromissoDe(string $tipo, int $registroId): ?array
    {
        if ($tipo === 'audiencia') {
            $audiencia = Audiencia::query()->find($registroId);

            return $audiencia ? $this->montarAudiencia($audiencia) : null;
        }

        $evento = Evento::query()->find($registroId);

        return $evento ? $this->montarEvento($evento) : null;
    }

    /**
     * @return array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}
     */
    private function montarAudiencia(Audiencia $audiencia): array
    {
        $audiencia->loadMissing(['processo.contatos', 'caso.contatos', 'responsaveis']);
        $detalhe = trim(($audiencia->processo?->numero_cnj ? 'Processo '.$audiencia->processo->numero_cnj.'.' : '').($audiencia->local ? ' Local: '.$audiencia->local.'.' : ''));

        return [
            'tipo' => 'audiencia',
            'registro_id' => $audiencia->id,
            'inicio' => $audiencia->data_hora,
            'contatos' => $this->clientes(collect([$audiencia->processo, $audiencia->caso])),
            'responsaveis' => $audiencia->responsaveis,
            'rotulo' => 'audiência',
            'detalhe' => $detalhe,
            'link' => $audiencia->link,
        ];
    }

    /**
     * @return array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}
     */
    private function montarEvento(Evento $evento): array
    {
        $evento->loadMissing(['processo.contatos', 'caso.contatos', 'responsaveis', 'atendimento.contatos', 'atendimento.responsaveis']);
        $doAtendimento = $evento->atendimento_id !== null;

        return [
            'tipo' => $doAtendimento ? 'atendimento' : 'evento',
            'registro_id' => $evento->id,
            'inicio' => $evento->inicio,
            'contatos' => $doAtendimento
                ? collect([$evento->atendimento?->contatoPrincipal()])->filter(fn (?Contato $contato): bool => $contato?->eCliente() === true)->values()
                : $this->clientes(collect([$evento->processo, $evento->caso])),
            'responsaveis' => $doAtendimento ? ($evento->atendimento?->responsaveis ?? collect()) : $evento->responsaveis,
            'rotulo' => $doAtendimento ? 'atendimento' : 'evento',
            'detalhe' => $evento->local ? 'Local: '.$evento->local.'.' : '',
            'link' => $evento->link_meet,
        ];
    }

    /**
     * Clientes (perfil Cliente) dos processos e casos informados, sem repetição.
     *
     * @param  Collection<int, mixed>  $vinculos
     * @return Collection<int, Contato>
     */
    private function clientes(Collection $vinculos): Collection
    {
        return $vinculos
            ->filter()
            ->flatMap(fn ($vinculo) => $vinculo->contatos)
            ->filter(fn (Contato $contato): bool => $contato->eCliente())
            ->unique('id')
            ->values();
    }

    /**
     * @param  array{tipo: string, registro_id: int, inicio: Carbon}  $compromisso
     */
    private function jaRegistrado(array $compromisso, Contato $contato): bool
    {
        return LembreteEnviado::query()
            ->withTrashed()
            ->where('tipo', $compromisso['tipo'])
            ->where('registro_id', $compromisso['registro_id'])
            ->where('contato_id', $contato->id)
            ->where('inicio_registro', $compromisso['inicio'])
            ->exists();
    }

    /**
     * Aviso de falha para os responsáveis do compromisso e para os administradores.
     *
     * @param  array{tipo: string, registro_id: int, inicio: Carbon, responsaveis: Collection<int, User>, rotulo: string}  $compromisso
     */
    private function avisarFalha(array $compromisso, Contato $contato, ?string $motivo): void
    {
        $destinatarios = $compromisso['responsaveis']
            ->merge(User::query()->where('ativo', true)->where('perfil', Perfil::Administrador)->get())
            ->unique('id')
            ->values();

        if ($destinatarios->isEmpty()) {
            return;
        }

        Notification::send($destinatarios, new Aviso(
            self::AVISO_FALHA,
            'Lembrete não enviado a '.$contato->nome,
            'O lembrete de '.$compromisso['rotulo'].' em '.$this->quando($compromisso['inicio']).' não foi enviado. '.$motivo,
            ['tipo' => $compromisso['tipo'], 'registro_id' => $compromisso['registro_id'], 'contato_id' => $contato->id],
        ));
    }

    /**
     * @param  array{inicio: Carbon, rotulo: string}  $compromisso
     */
    private function titulo(array $compromisso): string
    {
        return 'Lembrete: '.$compromisso['rotulo'].' em '.$this->quando($compromisso['inicio']);
    }

    /**
     * @param  array{inicio: Carbon, rotulo: string, detalhe: string}  $compromisso
     */
    private function mensagem(array $compromisso, Contato $contato): string
    {
        return 'Olá, '.$contato->nome.'.'."\n\n"
            .'Lembramos que você tem '.$compromisso['rotulo'].' marcado para '.$this->quando($compromisso['inicio']).'.'
            .($compromisso['detalhe'] !== '' ? ' '.$compromisso['detalhe'] : '')
            ."\n\nEm caso de dúvida, responda ao escritório.";
    }

    private function quando(Carbon $inicio): string
    {
        return $inicio->format('d/m/Y').' às '.$inicio->format('H:i');
    }
}
