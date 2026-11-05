<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Models\EscritorioDados;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Cores dos itens da agenda por tipo (evento, audiência, prazo, tarefa) e por situação no tempo:
 * atrasado (data passou e ainda está em aberto), dia da execução (hoje) e data futura.
 * São do escritório: valem para todos os usuários. Só administradores e advogados principais as alteram.
 */
final class CoresAgenda
{
    /** @var array<string, string> */
    public const TIPOS = [
        'evento' => 'Eventos',
        'audiencia' => 'Audiências',
        'prazo' => 'Prazos',
        'tarefa' => 'Tarefas',
    ];

    /** @var array<string, string> */
    public const ESTADOS = [
        'atrasado' => 'Atrasado',
        'hoje' => 'Dia da execução',
        'futuro' => 'Data futura',
    ];

    /** @var array<string, array<string, string>> */
    public const PADROES = [
        'evento' => ['atrasado' => '#F8D7DA', 'hoje' => '#E4F1EF', 'futuro' => '#EFEEE3'],
        'audiencia' => ['atrasado' => '#F8D7DA', 'hoje' => '#FCE7A7', 'futuro' => '#FDF3CF'],
        'prazo' => ['atrasado' => '#F5C6C6', 'hoje' => '#F9D7B5', 'futuro' => '#FBE9E3'],
        'tarefa' => ['atrasado' => '#F5C6C6', 'hoje' => '#DCE6E3', 'futuro' => '#F2F2EE'],
    ];

    /** @var array<string, array<string, string>>|null */
    private static ?array $cache = null;

    /**
     * Quem pode ver a seção e alterar as cores: administradores e advogados principais.
     */
    public static function podeGerir(?User $usuario): bool
    {
        return $usuario !== null && in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true);
    }

    /**
     * Cores do escritório (tipo => estado => hexadecimal), completadas pelos padrões.
     *
     * @return array<string, array<string, string>>
     */
    public static function atuais(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $salvas = EscritorioDados::atual()->cores_agenda ?? [];
        $cores = self::PADROES;

        foreach (array_keys(self::TIPOS) as $tipo) {
            foreach (array_keys(self::ESTADOS) as $estado) {
                $valor = $salvas[$tipo][$estado] ?? null;

                if (is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1) {
                    $cores[$tipo][$estado] = strtoupper($valor);
                }
            }
        }

        return self::$cache = $cores;
    }

    /**
     * Estado de um item da agenda no tempo, ou null quando já está concluído ou cancelado.
     *
     * @param  array{inicio: Carbon, status?: string}  $item
     */
    public static function estadoDoItem(array $item): ?string
    {
        if (($item['status'] ?? 'aberto') !== 'aberto') {
            return null;
        }

        $dia = $item['inicio']->copy()->startOfDay();
        $hoje = today();

        return match (true) {
            $dia->lt($hoje) => 'atrasado',
            $dia->isSameDay($hoje) => 'hoje',
            default => 'futuro',
        };
    }

    /**
     * Estilo inline do item: fundo na cor do estado e texto que contrasta com ele.
     *
     * @param  array{tipo: string, inicio: Carbon, status?: string}  $item
     */
    public static function estiloDoItem(array $item): string
    {
        $estado = self::estadoDoItem($item);
        $corDoTexto = self::corDoTextoDoItem($item);

        // Concluído ou cancelado: sem cor de prazo, só um tom neutro.
        if ($estado === null) {
            return 'background-color: #F2F2EE; color: '.($corDoTexto ?? '#595956').';';
        }

        $fundo = self::atuais()[$item['tipo']][$estado] ?? '#EFEEE3';

        return 'background-color: '.$fundo.'; color: '.($corDoTexto ?? self::textoPara($fundo)).';';
    }

    /**
     * Cor do texto pela situação: vermelho para atrasado, verde para o dia de hoje e azul para resolvido
     * (concluído, encerrado ou cancelado). Nos demais casos, null: segue a fonte normal.
     *
     * @param  array{inicio: Carbon, status?: string}  $item
     */
    public static function corDoTextoDoItem(array $item): ?string
    {
        // Realizado: cor de fonte padrão (o título fica riscado). Cancelado: cinza (também riscado).
        if (($item['status'] ?? 'aberto') === 'concluido') {
            return null;
        }

        if (($item['status'] ?? 'aberto') === 'cancelado') {
            return '#9CA3AF';
        }

        return match (self::estadoDoItem($item)) {
            'atrasado' => '#B91C1C',
            'hoje' => '#15803D',
            default => null,
        };
    }

    /**
     * Preto ou branco, o que tiver melhor contraste com o fundo informado.
     */
    public static function textoPara(string $hexadecimal): string
    {
        $r = hexdec(substr($hexadecimal, 1, 2));
        $g = hexdec(substr($hexadecimal, 3, 2));
        $b = hexdec(substr($hexadecimal, 5, 2));
        $luminancia = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminancia > 0.6 ? '#1F2A44' : '#FFFFFF';
    }

    /**
     * Esquece a leitura feita nesta requisição, para a próxima refletir uma gravação recente.
     */
    public static function esquecer(): void
    {
        self::$cache = null;
    }
}
