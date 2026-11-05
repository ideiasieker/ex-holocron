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
        'contatos.tabela' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.botao_novo' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Novo contato (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.tabela' => ['pagina' => 'Atendimentos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.botao_novo' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Novo atendimento (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.tabela' => ['pagina' => 'Publicações', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'notificacoes.tabela' => ['pagina' => 'Notificações', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.botao_novo' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Novo prazo (fundo)', 'padrao' => '#A8A254'],
        'audiencias.botao_novo' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Nova audiência (fundo)', 'padrao' => '#A8A254'],
        'agenda.tabela' => ['pagina' => 'Agenda', 'rotulo' => 'Lista de compromissos (fundo)', 'padrao' => '#FFFFFF'],
        'agenda.botao_novo' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Novo evento (fundo)', 'padrao' => '#A8A254'],
        'usuarios.tabela' => ['pagina' => 'Usuários', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'usuarios.botao_novo' => ['pagina' => 'Usuários', 'rotulo' => 'Botão Novo usuário (fundo)', 'padrao' => '#A8A254'],
        'contratos.tabela' => ['pagina' => 'Contratos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'contratos.botao_novo' => ['pagina' => 'Contratos', 'rotulo' => 'Botão Novo contrato (fundo)', 'padrao' => '#A8A254'],
        'mensagens.botao_novo' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Nova mensagem (fundo)', 'padrao' => '#A8A254'],
        'financeiro.botao_novo' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Novo lançamento (fundo)', 'padrao' => '#A8A254'],
        'processos.bloco_dados' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Dados do processo (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_partes' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Partes (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_historicos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Últimos históricos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_recursos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Recursos e desdobramentos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_apensos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Apensos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_proximas' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Próximas atividades (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_atendimentos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Atendimentos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_honorarios' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Honorários (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_despesas' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Despesas (fundo)', 'padrao' => '#FFFFFF'],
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

    /**
     * Remove a cor salva de um item, que volta ao padrão do sistema.
     */
    public static function restaurar(string $chave): void
    {
        $escritorio = EscritorioDados::atual();
        $personalizacoes = $escritorio->personalizacoes ?? [];
        unset($personalizacoes[$chave]);

        $escritorio->personalizacoes = $personalizacoes;
        $escritorio->save();
    }
}
