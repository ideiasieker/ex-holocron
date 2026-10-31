<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Link "Adicionar ao Google Agenda": abre o Google Agenda com o compromisso
 * preenchido, para o usuário salvar na própria agenda (pedido do
 * administrador em 31/10/2026). Nada é enviado ao Google pelo sistema; a
 * sincronização automática vem com a integração (Fase 4).
 */
class GoogleAgenda
{
    public static function link(string $titulo, CarbonInterface $inicio, ?CarbonInterface $fim = null, bool $diaInteiro = false, ?string $detalhes = null, ?string $local = null): string
    {
        if ($diaInteiro) {
            $de = Carbon::parse($inicio)->startOfDay();
            // No Google, o fim do dia inteiro é o dia seguinte (exclusivo).
            $ate = Carbon::parse($fim ?? $inicio)->startOfDay()->addDay();
            $datas = $de->format('Ymd').'/'.$ate->format('Ymd');
        } else {
            // As horas são gravadas como digitadas (horário de Brasília): vão sem "Z", com o fuso em ctz.
            $de = Carbon::parse($inicio);
            $ate = Carbon::parse($fim ?? Carbon::parse($inicio)->addHour());
            $datas = $de->format('Ymd\THis').'/'.$ate->format('Ymd\THis');
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query(array_filter([
            'action' => 'TEMPLATE',
            'text' => Str::limit($titulo, 200),
            'dates' => $datas,
            'details' => $detalhes !== null ? Str::limit($detalhes, 1500) : null,
            'location' => $local,
            'ctz' => 'America/Sao_Paulo',
        ]), '', '&', PHP_QUERY_RFC3986);
    }
}
