<?php

namespace App\Console\Commands;

use App\Mail\ResumoDiario;
use App\Models\User;
use App\Services\Disparos;
use App\Services\Email\EmailTransacional;
use App\Support\ResumoEmail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envia o resumo por e-mail: fim-do-dia (18h) ou manha (07h), para quem recebe cópia.
 */
#[Signature('emails:resumo {periodo : fim-do-dia ou manha}')]
#[Description('Envia o resumo por e-mail (18h: fim-do-dia; 07h: manha)')]
class EnviarResumoEmail extends Command
{
    public function handle(EmailTransacional $transacional): int
    {
        $periodo = (string) $this->argument('periodo');

        if (! in_array($periodo, [ResumoEmail::FIM_DO_DIA, ResumoEmail::MANHA], true)) {
            $this->error('Período inválido.');

            return self::FAILURE;
        }

        if (! $transacional->configurado()) {
            $this->warn('E-mail transacional não configurado: nada enviado.');

            return self::SUCCESS;
        }

        $tipo = $periodo === ResumoEmail::FIM_DO_DIA ? Disparos::RESUMO_FIM_DO_DIA : Disparos::RESUMO_MANHA;

        if (! Disparos::ativo($tipo)) {
            $this->warn('Resumo desligado nas configurações de disparos: nada enviado.');

            return self::SUCCESS;
        }

        $configuracao = Disparos::configuracao($tipo);
        $assunto = $configuracao['assunto'];
        $modelo = trim((string) $configuracao['corpo']) !== '' ? (string) $configuracao['corpo'] : Disparos::CORPO_RESUMO;
        [$endereco, $nome] = $transacional->remetente();
        $enviados = 0;

        User::query()->where('ativo', true)->get()
            ->each(function (User $usuario) use ($periodo, $assunto, $modelo, $configuracao, $transacional, $endereco, $nome, &$enviados): void {
                $secoes = ResumoEmail::secoes($usuario, $periodo, $configuracao['secoes'], $configuracao['rotulos'], $configuracao['formatos'], $configuracao['separadores']);

                if ($secoes === []) {
                    return;
                }

                // Principal de comunicações (ou o de acesso, se não houver) e as cópias marcadas. Uma vez por dia e período.
                $destinos = $usuario->destinosDoResumo();

                if ($destinos === []) {
                    return;
                }

                try {
                    $corpoHtml = Disparos::renderizarHtml($modelo, ['nome' => $usuario->name, 'data' => now()->format('d/m/Y')], ['resumo' => ResumoEmail::htmlDasSecoes($secoes)]);
                    Mail::mailer($transacional->preparar())->to($destinos)->send(new ResumoDiario($assunto, $secoes, $endereco, $nome, $corpoHtml));
                    ResumoEmail::marcarTarefasEnviadas($usuario);
                    $enviados++;
                } catch (Throwable $erro) {
                    $this->error("Falha com {$usuario->name}: ".mb_substr($erro->getMessage(), 0, 120));
                }
            });

        $this->info("Resumo {$periodo}: {$enviados} envio(s).");

        return self::SUCCESS;
    }
}
