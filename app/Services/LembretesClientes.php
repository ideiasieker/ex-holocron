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
 * ou erro de envio) ficam registradas e geram aviso ao responsável e aos administradores.
 */
class LembretesClientes
{
    public const JANELA_HORAS = 24;

    public const AVISO_FALHA = 'lembrete_cliente_falhou';

    public function __construct(private EmailTransacional $transacional) {}

    /**
     * @return int quantidade de lembretes enviados nesta execução
     */
    public function enviar(): int
    {
        if (! $this->transacional->configurado()) {
            return 0;
        }

        [$endereco, $nome] = $this->transacional->remetente();
        $mailer = $this->transacional->preparar();
        $enviados = 0;

        foreach ($this->compromissos(now(), now()->addHours(self::JANELA_HORAS)) as $compromisso) {
            foreach ($compromisso['contatos'] as $contato) {
                if ($this->jaRegistrado($compromisso, $contato)) {
                    continue;
                }

                $email = $contato->emailPrincipal();

                if (! filled($email)) {
                    $this->registrar($compromisso, $contato, null, LembreteEnviado::SEM_CANAL, 'Cliente sem e-mail cadastrado.');

                    continue;
                }

                try {
                    Mail::mailer($mailer)->to($email)->send(new CopiaNotificacao(
                        $this->titulo($compromisso),
                        $this->mensagem($compromisso, $contato),
                        $compromisso['link'],
                        $endereco,
                        $nome,
                    ));
                } catch (Throwable $erro) {
                    Log::warning('Falha ao enviar lembrete a cliente', ['tipo' => $compromisso['tipo'], 'registro_id' => $compromisso['registro_id'], 'erro' => $erro->getMessage()]);
                    $this->registrar($compromisso, $contato, $email, LembreteEnviado::FALHOU, 'Erro no envio: '.Str::limit($erro->getMessage(), 180, ''));

                    continue;
                }

                $this->registrar($compromisso, $contato, $email, LembreteEnviado::ENVIADO, null);
                $enviados++;
            }
        }

        return $enviados;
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
            ->with(['processo.contatos', 'caso.contatos', 'responsaveis'])
            ->get()
            ->each(function (Audiencia $audiencia) use ($compromissos): void {
                $detalhe = trim(($audiencia->processo?->numero_cnj ? 'Processo '.$audiencia->processo->numero_cnj.'.' : '').($audiencia->local ? ' Local: '.$audiencia->local.'.' : ''));

                $compromissos->push([
                    'tipo' => 'audiencia',
                    'registro_id' => $audiencia->id,
                    'inicio' => $audiencia->data_hora,
                    'contatos' => $this->clientes(collect([$audiencia->processo, $audiencia->caso])),
                    'responsaveis' => $audiencia->responsaveis,
                    'rotulo' => 'audiência',
                    'detalhe' => $detalhe,
                    'link' => $audiencia->link,
                ]);
            });

        Evento::query()
            ->whereBetween('inicio', [$inicio, $fim])
            ->where('situacao', '!=', SituacaoEvento::Cancelado->value)
            ->with(['processo.contatos', 'caso.contatos', 'responsaveis', 'atendimento.contatos', 'atendimento.responsaveis'])
            ->get()
            ->each(function (Evento $evento) use ($compromissos): void {
                $doAtendimento = $evento->atendimento_id !== null;

                $compromissos->push([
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
                ]);
            });

        return $compromissos;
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
     * @param  array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, responsaveis: Collection<int, User>, rotulo: string, detalhe: string, link: ?string}  $compromisso
     */
    private function registrar(array $compromisso, Contato $contato, ?string $email, string $situacao, ?string $motivo): void
    {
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
     * Aviso de falha para os responsáveis do compromisso e para os administradores, sem repetição.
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
