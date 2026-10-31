<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Agenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Assinatura da Agenda no Google Agenda (decisão do administrador em
 * 31/10/2026): endereço secreto por usuário, no formato iCalendar, com os
 * compromissos dele (os que ele pode ver, de 30 dias atrás a um ano à
 * frente). O Google Agenda lê o endereço sozinho, de tempos em tempos.
 *
 * Ligada só quando AGENDA_ASSINATURA=true (produção). Só o hash da chave
 * fica no banco; gerar de novo invalida o endereço anterior.
 */
class AgendaAssinaturaController extends Controller
{
    public function gerar(Request $request): RedirectResponse
    {
        abort_unless(config('app.agenda_assinatura'), 404);

        $chave = Str::random(48);
        $request->user()->forceFill(['agenda_chave_hash' => hash('sha256', $chave), 'agenda_chave_gerada_em' => now()])->save();

        return redirect()->route('agenda.index')->with('endereco_assinatura', route('agenda.assinatura', ['chave' => $chave]));
    }

    public function revogar(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['agenda_chave_hash' => null, 'agenda_chave_gerada_em' => null])->save();

        return redirect()->route('agenda.index')->with('status', 'Endereço de assinatura desligado. O Google Agenda para de receber os compromissos.');
    }

    /**
     * Sem login: quem tem o endereço lê. Por isso o endereço é secreto.
     */
    public function feed(string $chave, Agenda $agenda): Response
    {
        abort_unless(config('app.agenda_assinatura'), 404);

        $usuario = User::query()->where('agenda_chave_hash', hash('sha256', $chave))->where('ativo', true)->first();
        abort_if($usuario === null, 404);

        $itens = $agenda->itens($usuario, today()->subDays(30), today()->addYear(), array_keys(Agenda::TIPOS), [$usuario->id]);
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'holocron';

        $linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Holocron//Agenda//PT-BR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->texto(config('app.name').' · '.$usuario->name), 'X-WR-TIMEZONE:America/Sao_Paulo'];

        foreach ($itens as $item) {
            if ($item['cancelado'] ?? false) {
                continue;
            }

            $inicio = Carbon::parse($item['inicio']);
            $linhas[] = 'BEGIN:VEVENT';
            $linhas[] = 'UID:'.hash('sha1', $item['url']).'@'.$host;
            $linhas[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');

            if ($item['dia_inteiro']) {
                $linhas[] = 'DTSTART;VALUE=DATE:'.$inicio->format('Ymd');
                $linhas[] = 'DTEND;VALUE=DATE:'.$inicio->copy()->addDay()->format('Ymd');
            } else {
                // As horas são gravadas como digitadas (horário de Brasília).
                $linhas[] = 'DTSTART;TZID=America/Sao_Paulo:'.$inicio->format('Ymd\THis');
                $linhas[] = 'DTEND;TZID=America/Sao_Paulo:'.$inicio->copy()->addHour()->format('Ymd\THis');
            }

            $linhas[] = 'SUMMARY:'.$this->texto($item['titulo']);
            $linhas[] = 'DESCRIPTION:'.$this->texto(trim(($item['detalhe'] ? $item['detalhe']."\n" : '').$item['url']));
            $linhas[] = 'URL:'.$item['url'];
            $linhas[] = 'END:VEVENT';
        }

        $linhas[] = 'END:VCALENDAR';

        return response(implode("\r\n", $linhas)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }

    /**
     * Texto do iCalendar: escapa vírgula, ponto e vírgula, barra e quebra de linha.
     */
    private function texto(string $valor): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $valor);
    }
}
