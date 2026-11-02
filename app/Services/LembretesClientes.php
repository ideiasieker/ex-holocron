<?php

namespace App\Services;

use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Mail\CopiaNotificacao;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\LembreteEnviado;
use App\Services\Email\EmailTransacional;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Lembretes de 24h a clientes externos: audiências, eventos e atendimentos que começam nas próximas 24 horas.
 * Cada lembrete é enviado uma única vez por cliente e por horário do compromisso.
 */
class LembretesClientes
{
    public const JANELA_HORAS = 24;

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
                $email = $contato->emailPrincipal();

                if (! filled($email) || $this->jaEnviado($compromisso, $contato)) {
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

                    continue;
                }

                LembreteEnviado::query()->create([
                    'tipo' => $compromisso['tipo'],
                    'registro_id' => $compromisso['registro_id'],
                    'contato_id' => $contato->id,
                    'inicio_registro' => $compromisso['inicio'],
                    'email' => $email,
                    'enviado_em' => now(),
                ]);
                $enviados++;
            }
        }

        return $enviados;
    }

    /**
     * @return Collection<int, array{tipo: string, registro_id: int, inicio: Carbon, contatos: Collection<int, Contato>, rotulo: string, detalhe: string, link: ?string}>
     */
    private function compromissos(Carbon $inicio, Carbon $fim): Collection
    {
        $compromissos = collect();

        Audiencia::query()
            ->whereBetween('data_hora', [$inicio, $fim])
            ->where('situacao', '!=', SituacaoAudiencia::Cancelada->value)
            ->with(['processo.contatos', 'caso.contatos'])
            ->get()
            ->each(function (Audiencia $audiencia) use ($compromissos): void {
                $detalhe = trim(($audiencia->processo?->numero_cnj ? 'Processo '.$audiencia->processo->numero_cnj.'.' : '').($audiencia->local ? ' Local: '.$audiencia->local.'.' : ''));

                $compromissos->push([
                    'tipo' => 'audiencia',
                    'registro_id' => $audiencia->id,
                    'inicio' => $audiencia->data_hora,
                    'contatos' => $this->clientes(collect([$audiencia->processo, $audiencia->caso])),
                    'rotulo' => 'audiência',
                    'detalhe' => $detalhe,
                    'link' => $audiencia->link,
                ]);
            });

        Evento::query()
            ->whereBetween('inicio', [$inicio, $fim])
            ->where('situacao', '!=', SituacaoEvento::Cancelado->value)
            ->with(['processo.contatos', 'caso.contatos', 'atendimento.contatos'])
            ->get()
            ->each(function (Evento $evento) use ($compromissos): void {
                $doAtendimento = $evento->atendimento_id !== null;
                $contatos = $doAtendimento
                    ? collect([$evento->atendimento?->contatoPrincipal()])->filter()->values()
                    : $this->clientes(collect([$evento->processo, $evento->caso]));

                $compromissos->push([
                    'tipo' => $doAtendimento ? 'atendimento' : 'evento',
                    'registro_id' => $evento->id,
                    'inicio' => $evento->inicio,
                    'contatos' => $contatos,
                    'rotulo' => $doAtendimento ? 'atendimento' : 'evento',
                    'detalhe' => trim(($evento->local ? 'Local: '.$evento->local.'.' : '')),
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
    private function jaEnviado(array $compromisso, Contato $contato): bool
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
