<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Mail\CopiaNotificacao;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\DisparoModelo;
use App\Models\Evento;
use App\Models\Lancamento;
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
 * Lembretes a clientes externos: audiências, eventos e atendimentos. Ligado, antecedência e textos vêm da
 * configuração de disparos (tela Configurações › Integrações › Disparos de e-mail). Cada lembrete é tratado uma
 * única vez por cliente e por horário. Falhas geram aviso (responsável e/ou administradores) e podem ser reenviadas.
 */
class LembretesClientes
{
    public const AVISO_FALHA = 'lembrete_cliente_falhou';

    /** Janela máxima olhada a cada execução; cada tipo filtra pela própria antecedência. */
    private const JANELA_MAXIMA_HORAS = 168;

    public function __construct(private EmailTransacional $transacional) {}

    /**
     * @return int quantidade de lembretes enviados nesta execução
     */
    public function enviar(): int
    {
        if (! $this->transacional->configurado()) {
            return 0;
        }

        $enviados = 0;

        foreach ($this->todosOsCompromissos() as $compromisso) {
            $configuracao = Disparos::configuracao($compromisso['disparo']);

            if (! $configuracao['ativo'] || $compromisso['inicio']->gt(now()->addHours((int) $configuracao['antecedencia_horas']))) {
                continue;
            }

            foreach ($compromisso['contatos'] as $contato) {
                if ($this->jaRegistrado($compromisso, $contato)) {
                    continue;
                }

                $resultado = $this->tentarEnviar($compromisso, $contato, $configuracao);

                if ($resultado === LembreteEnviado::ENVIADO) {
                    $enviados++;
                }

                $this->registrar($compromisso, $contato, $resultado, $this->motivoDe($resultado), $configuracao);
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

        if (! $this->transacional->configurado() || $compromisso === null || $contato === null) {
            return $lembrete->situacao;
        }

        $configuracao = Disparos::configuracao($compromisso['disparo']);

        if (! $configuracao['ativo']) {
            return $lembrete->situacao;
        }

        $resultado = $this->tentarEnviar($compromisso, $contato, $configuracao);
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
     * @param  array<string, mixed>  $configuracao
     */
    private function tentarEnviar(array $compromisso, Contato $contato, array $configuracao): string
    {
        $email = $contato->emailPrincipal();

        if (! filled($email)) {
            return LembreteEnviado::SEM_CANAL;
        }

        [$endereco, $nome] = $this->transacional->remetente();
        $variaveis = $this->variaveis($compromisso, $contato);

        try {
            Mail::mailer($this->transacional->preparar())->to($email)->send(new CopiaNotificacao(
                Disparos::renderizar($configuracao['assunto'], $variaveis),
                Disparos::renderizar($configuracao['corpo'], $variaveis),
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
     * @param  array<string, mixed>  $configuracao
     */
    private function registrar(array $compromisso, Contato $contato, string $resultado, ?string $motivo, array $configuracao): void
    {
        $situacao = Str::before($resultado, '|');

        LembreteEnviado::query()->create([
            'tipo' => $compromisso['tipo'],
            'registro_id' => $compromisso['registro_id'],
            'contato_id' => $contato->id,
            'inicio_registro' => $compromisso['inicio'],
            'email' => $contato->emailPrincipal(),
            'situacao' => $situacao,
            'motivo' => $motivo,
            'enviado_em' => $situacao === LembreteEnviado::ENVIADO ? now() : null,
        ]);

        if ($situacao !== LembreteEnviado::ENVIADO) {
            $this->avisarFalha($compromisso, $contato, $motivo);
        }
    }

    /**
     * Aviso de falha aos destinatários configurados (responsável e/ou administradores), se o aviso estiver ligado.
     */
    private function avisarFalha(array $compromisso, Contato $contato, ?string $motivo): void
    {
        $configuracao = Disparos::configuracao(Disparos::AVISO_FALHA_LEMBRETE);

        if (! $configuracao['ativo']) {
            return;
        }

        $destinatarios = collect();

        if (in_array('responsavel', $configuracao['destinatarios'], true)) {
            $destinatarios = $destinatarios->merge($compromisso['responsaveis']);
        }

        if (in_array('administrador', $configuracao['destinatarios'], true)) {
            $destinatarios = $destinatarios->merge(User::query()->where('ativo', true)->where('perfil', Perfil::Administrador)->get());
        }

        $destinatarios = $destinatarios->unique('id')->values();

        if ($destinatarios->isEmpty()) {
            return;
        }

        $variaveis = array_merge($this->variaveis($compromisso, $contato), ['motivo' => (string) $motivo]);

        Notification::send($destinatarios, new Aviso(
            self::AVISO_FALHA,
            Disparos::renderizar($configuracao['assunto'], $variaveis),
            Disparos::renderizar($configuracao['corpo'], $variaveis),
            ['tipo' => $compromisso['tipo'], 'registro_id' => $compromisso['registro_id'], 'contato_id' => $contato->id],
        ));
    }

    /**
     * @return array<string, string>
     */
    private function variaveis(array $compromisso, Contato $contato): array
    {
        return [
            'nome' => (string) $contato->nome,
            'tipo' => $compromisso['rotulo'],
            'data' => $compromisso['inicio']->format('d/m/Y'),
            'hora' => $compromisso['inicio']->format('H:i'),
            'detalhe' => $compromisso['detalhe'],
            'motivo' => '',
            'valor' => (string) ($compromisso['valor'] ?? ''),
            'vencimento' => (string) ($compromisso['vencimento'] ?? ''),
            'descricao' => (string) ($compromisso['descricao'] ?? ''),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    /**
     * Lembretes padrão (audiência, evento, atendimento), modelos próprios por data e cobranças em aberto.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function todosOsCompromissos(): Collection
    {
        $base = $this->compromissos(now(), now()->addHours(self::JANELA_MAXIMA_HORAS));
        $modelos = DisparoModelo::query()->where('ativo', true)->get();
        $todos = $base->map(fn (array $compromisso): array => array_merge($compromisso, ['disparo' => $compromisso['padrao']]));

        foreach ($modelos as $modelo) {
            $chave = Disparos::PREFIXO_MODELO.$modelo->id;

            if ($modelo->gatilho === DisparoModelo::GATILHO_COBRANCA) {
                $todos = $todos->merge($this->cobrancas($chave));

                continue;
            }

            $todos = $todos->merge(
                $base->filter(fn (array $compromisso): bool => $compromisso['padrao_gatilho'] === $modelo->gatilho)
                    ->map(fn (array $compromisso): array => array_merge($compromisso, ['disparo' => $chave, 'tipo' => $chave])),
            );
        }

        return $todos->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function cobrancas(string $chave): Collection
    {
        return Lancamento::query()
            ->where('tipo', TipoLancamento::Receita->value)
            ->whereIn('situacao', [SituacaoLancamento::Previsto->value, SituacaoLancamento::Atrasado->value])
            ->whereNotNull('data_vencimento')
            ->where('data_vencimento', '<=', now()->addHours(self::JANELA_MAXIMA_HORAS))
            ->with(['processo.contatos', 'caso.contatos'])
            ->get()
            ->map(fn (Lancamento $lancamento): array => $this->montarCobranca($lancamento, $chave));
    }

    /**
     * @return array<string, mixed>
     */
    private function montarCobranca(Lancamento $lancamento, string $chave): array
    {
        $vencimento = $lancamento->data_vencimento->copy()->startOfDay();

        return [
            'tipo' => $chave,
            'disparo' => $chave,
            'padrao' => null,
            'padrao_gatilho' => DisparoModelo::GATILHO_COBRANCA,
            'registro_id' => $lancamento->id,
            'inicio' => $vencimento,
            'contatos' => $this->clientes(collect([$lancamento->processo, $lancamento->caso])),
            'responsaveis' => collect(),
            'rotulo' => 'cobrança',
            'detalhe' => trim(($lancamento->descricao ? $lancamento->descricao.'.' : '').' Valor: R$ '.number_format((float) $lancamento->valor, 2, ',', '.').'.'),
            'link' => null,
            'valor' => 'R$ '.number_format((float) $lancamento->valor, 2, ',', '.'),
            'vencimento' => $vencimento->format('d/m/Y'),
            'descricao' => (string) $lancamento->descricao,
        ];
    }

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
     * @return array<string, mixed>|null
     */
    private function compromissoDe(string $tipo, int $registroId): ?array
    {
        if (Disparos::ehModelo($tipo)) {
            $modelo = DisparoModelo::query()->find(Disparos::idDoModelo($tipo));

            if ($modelo === null) {
                return null;
            }

            if ($modelo->gatilho === DisparoModelo::GATILHO_COBRANCA) {
                $lancamento = Lancamento::query()->find($registroId);

                return $lancamento ? $this->montarCobranca($lancamento, $tipo) : null;
            }

            $base = $modelo->gatilho === DisparoModelo::GATILHO_AUDIENCIA
                ? (($audiencia = Audiencia::query()->find($registroId)) ? $this->montarAudiencia($audiencia) : null)
                : (($evento = Evento::query()->find($registroId)) ? $this->montarEvento($evento) : null);

            return $base ? array_merge($base, ['disparo' => $tipo, 'tipo' => $tipo]) : null;
        }

        if ($tipo === 'audiencia') {
            $audiencia = Audiencia::query()->find($registroId);

            return $audiencia ? $this->montarAudiencia($audiencia) : null;
        }

        $evento = Evento::query()->find($registroId);

        return $evento ? $this->montarEvento($evento) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function montarAudiencia(Audiencia $audiencia): array
    {
        $audiencia->loadMissing(['processo.contatos', 'caso.contatos', 'responsaveis']);
        $detalhe = trim(($audiencia->processo?->numero_cnj ? 'Processo '.$audiencia->processo->numero_cnj.'.' : '').($audiencia->local ? ' Local: '.$audiencia->local.'.' : ''));

        return [
            'tipo' => 'audiencia',
            'disparo' => Disparos::LEMBRETE_AUDIENCIA,
            'padrao' => Disparos::LEMBRETE_AUDIENCIA,
            'padrao_gatilho' => DisparoModelo::GATILHO_AUDIENCIA,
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
     * @return array<string, mixed>
     */
    private function montarEvento(Evento $evento): array
    {
        $evento->loadMissing(['processo.contatos', 'caso.contatos', 'responsaveis', 'atendimento.contatos', 'atendimento.responsaveis']);
        $doAtendimento = $evento->atendimento_id !== null;

        return [
            'tipo' => $doAtendimento ? 'atendimento' : 'evento',
            'disparo' => $doAtendimento ? Disparos::LEMBRETE_ATENDIMENTO : Disparos::LEMBRETE_EVENTO,
            'padrao' => $doAtendimento ? Disparos::LEMBRETE_ATENDIMENTO : Disparos::LEMBRETE_EVENTO,
            'padrao_gatilho' => $doAtendimento ? DisparoModelo::GATILHO_ATENDIMENTO : DisparoModelo::GATILHO_EVENTO,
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
}
