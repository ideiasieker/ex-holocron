<?php

namespace App\Support;

use App\Models\EscritorioDados;

/**
 * Itens de tela que podem ter cor própria, um a um (Configurações › Aparência).
 * A cor salva vale para o tema Dashboard, que o escritório oferece a todos os usuários.
 *
 * Regra: todo item listado aqui precisa existir na tela como data-personalizavel="chave",
 * e toda tela que tiver data-personalizavel precisa ter o item listado aqui.
 * Teste: ItensPersonalizaveisTest. Ao criar um campo, bloco ou botão novo, cadastre-o aqui.
 */
class ItensPersonalizaveis
{
    /**
     * @var array<string, array{pagina: string, rotulo: string, padrao: string}>
     */
    public const ITENS = [
        'inicio.blocos' => ['pagina' => 'Início', 'rotulo' => 'Blocos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.tabela' => ['pagina' => 'Processos', 'rotulo' => 'Tabela de processos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.botao_novo' => ['pagina' => 'Processos', 'rotulo' => 'Botão Novo processo (fundo)', 'padrao' => '#A8A254'],
        'tarefas.tabela' => ['pagina' => 'Tarefas', 'rotulo' => 'Tabela de tarefas (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.botao_nova' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Nova tarefa (fundo)', 'padrao' => '#A8A254'],
    ];

    /**
     * Cores salvas pelo administrador, só com chaves conhecidas e valores hexadecimais.
     *
     * @return array<string, string>
     */
    public static function doEscritorio(): array
    {
        return collect(EscritorioDados::atual()->personalizacoes ?? [])
            ->filter(fn ($valor, $chave): bool => array_key_exists($chave, self::ITENS) && is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1)
            ->map(fn (string $valor): string => strtoupper($valor))
            ->all();
    }

    /**
     * Salva as cores. Valor vazio volta ao padrão do sistema (sem regra).
     *
     * @param  array<string, mixed>  $valores
     */
    public static function salvar(array $valores): void
    {
        $escritorio = EscritorioDados::atual();

        $escritorio->personalizacoes = collect($valores)
            ->filter(fn ($valor, $chave): bool => array_key_exists($chave, self::ITENS) && is_string($valor) && $valor !== '')
            ->map(fn (string $valor): string => strtoupper($valor))
            ->all();

        $escritorio->save();
    }

    /**
     * Bloco de CSS que aplica as cores salvas, só no tema Dashboard.
     */
    public static function css(): string
    {
        $regras = collect(self::doEscritorio())
            ->map(fn (string $valor, string $chave): string => "html[data-tema='dashboard'] [data-personalizavel='{$chave}'] { background-color: {$valor} !important; }")
            ->implode(' ');

        return $regras;
    }
}
