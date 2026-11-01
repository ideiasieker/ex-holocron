<?php

namespace App\Support;

use App\Enums\Modulo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Menu lateral (especificação funcional, seção 5): 37 itens em 7 grupos.
 *
 * - "aberto": mostra os subitens por padrão.
 * - "fechado": mostra só a linha do grupo até o usuário abrir.
 * - "unico": item sem filhos.
 * - coluna_secundaria: os itens abrem numa coluna ao lado da sidebar.
 *
 * Cada item informa o módulo de permissão (D35). Itens de módulos que o
 * usuário não acessa somem do menu. Itens sem tela pronta apontam para a
 * página "em construção".
 */
class Menu
{
    /**
     * @return list<array{chave: string, rotulo: string, icone: string, estado: string, coluna_secundaria: bool, itens: list<array{rotulo: string, url: string, rota: ?string, filhos: list<string>}>}>
     */
    public static function paraUsuario(User $usuario): array
    {
        $grupos = [];

        foreach (self::definicao() as $grupo) {
            $itens = [];

            foreach ($grupo['itens'] as $item) {
                $modulo = $item['modulo'] ?? null;

                if ($modulo instanceof Modulo && Gate::forUser($usuario)->denies($modulo->value.'.acessar')) {
                    continue;
                }

                $rota = $item['rota'] ?? null;
                $temRota = $rota !== null && Route::has($rota);

                $itens[] = [
                    'rotulo' => $item['rotulo'],
                    'url' => $temRota ? route($rota, $item['parametros'] ?? []) : route('em-construcao', Str::slug($grupo['rotulo'].' '.$item['rotulo'])),
                    'rota' => $temRota ? $rota : null,
                    'filhos' => $item['filhos'] ?? [],
                ];
            }

            if ($itens === []) {
                continue;
            }

            $grupos[] = [
                'chave' => $grupo['chave'],
                'rotulo' => $grupo['rotulo'],
                'icone' => $grupo['icone'],
                'estado' => $grupo['estado'],
                'coluna_secundaria' => $grupo['coluna_secundaria'] ?? false,
                'itens' => $itens,
            ];
        }

        return $grupos;
    }

    /**
     * Total de itens do menu completo (sem filtro de permissão).
     */
    /**
     * Ícone de cada item do menu, pela rota (quando não houver correspondência, o item fica sem ícone).
     *
     * @param  array<string, mixed>  $item
     */
    public static function iconeDoItem(array $item): ?string
    {
        $rota = (string) ($item['rota'] ?? '');

        return match (true) {
            str_starts_with($rota, 'agenda.') => 'agenda',
            str_starts_with($rota, 'mensagens.') => 'mensagem',
            str_starts_with($rota, 'contatos.'), str_starts_with($rota, 'clientes.') => 'pessoa',
            str_starts_with($rota, 'tarefas.') => 'tarefa',
            str_starts_with($rota, 'publicacoes.') => 'publicacao',
            str_starts_with($rota, 'atendimentos.') => 'atendimento',
            str_starts_with($rota, 'processos.'), str_starts_with($rota, 'casos.') => 'processo',
            default => null,
        };
    }

    public static function totalDeItens(): int
    {
        return array_sum(array_map(
            fn (array $grupo): int => $grupo['estado'] === 'unico' ? 0 : count($grupo['itens']),
            self::definicao(),
        ));
    }

    /**
     * Título de uma página "em construção" a partir do slug do item.
     */
    public static function rotuloPorSlug(string $slug): ?string
    {
        foreach (self::definicao() as $grupo) {
            foreach ($grupo['itens'] as $item) {
                if (Str::slug($grupo['rotulo'].' '.$item['rotulo']) === $slug) {
                    return $grupo['estado'] === 'unico' ? $item['rotulo'] : $grupo['rotulo'].' › '.$item['rotulo'];
                }
            }
        }

        return null;
    }

    /**
     * @return list<array{chave: string, rotulo: string, icone: string, estado: string, coluna_secundaria?: bool, itens: list<array{rotulo: string, modulo?: ?Modulo, rota?: string, filhos?: list<string>}>}>
     */
    private static function definicao(): array
    {
        return [
            [
                'chave' => 'area-de-trabalho',
                'rotulo' => 'Área de Trabalho',
                'icone' => 'trabalho',
                'estado' => 'aberto',
                'itens' => [
                    ['rotulo' => 'Agenda', 'modulo' => Modulo::Agenda, 'rota' => 'agenda.index'],
                    ['rotulo' => 'Contatos', 'modulo' => Modulo::Contatos, 'rota' => 'contatos.index'],
                    ['rotulo' => 'Mensagens', 'rota' => 'mensagens.index'],
                    ['rotulo' => 'Tarefas', 'modulo' => Modulo::Tarefas, 'rota' => 'tarefas.index'],
                    ['rotulo' => 'Notificações', 'rota' => 'notificacoes.index'],
                ],
            ],
            [
                'chave' => 'documentos',
                'rotulo' => 'Documentos',
                'icone' => 'documentos',
                'estado' => 'fechado',
                'itens' => [
                    ['rotulo' => 'Arquivos', 'modulo' => Modulo::Documentos, 'rota' => 'arquivos.index'],
                    ['rotulo' => 'Contratos', 'modulo' => Modulo::Contratos, 'rota' => 'documentos.lista', 'parametros' => ['contratos']],
                    ['rotulo' => 'Procurações', 'modulo' => Modulo::Procuracoes, 'rota' => 'documentos.lista', 'parametros' => ['procuracoes']],
                    ['rotulo' => 'Modelos', 'modulo' => Modulo::Modelos, 'rota' => 'documentos.modelos'],
                    ['rotulo' => 'Criador de Peças', 'modulo' => Modulo::Modelos, 'rota' => 'documentos.posterior', 'parametros' => ['criador-de-pecas']],
                    ['rotulo' => 'Jurisprudência', 'rota' => 'documentos.posterior', 'parametros' => ['jurisprudencia']],
                    ['rotulo' => 'Inteligência Artificial', 'rota' => 'documentos.posterior', 'parametros' => ['inteligencia-artificial']],
                ],
            ],
            [
                'chave' => 'juridico',
                'rotulo' => 'Jurídico',
                'icone' => 'juridico',
                'estado' => 'aberto',
                'itens' => [
                    ['rotulo' => 'Atendimento', 'modulo' => Modulo::Atendimento, 'rota' => 'atendimentos.index'],
                    ['rotulo' => 'Casos', 'modulo' => Modulo::Casos, 'rota' => 'casos.index'],
                    ['rotulo' => 'Clientes', 'modulo' => Modulo::Clientes, 'rota' => 'clientes.index'],
                    ['rotulo' => 'Processos', 'modulo' => Modulo::Processos, 'rota' => 'processos.index'],
                    ['rotulo' => 'Publicações', 'modulo' => Modulo::Publicacoes, 'rota' => 'publicacoes.index'],
                ],
            ],
            [
                'chave' => 'prazos-audiencias',
                'rotulo' => 'Prazos e Audiências',
                'icone' => 'prazos',
                'estado' => 'unico',
                'itens' => [
                    ['rotulo' => 'Prazos e Audiências', 'modulo' => Modulo::PrazosAudiencias, 'rota' => 'prazos-audiencias.index'],
                ],
            ],
            [
                'chave' => 'financeiro',
                'rotulo' => 'Financeiro',
                'icone' => 'financeiro',
                'estado' => 'fechado',
                'itens' => [
                    ['rotulo' => 'Livro Caixa', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.livro-caixa'],
                    ['rotulo' => 'Honorários', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.honorarios'],
                    ['rotulo' => 'Lançamentos', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.lancamentos'],
                    ['rotulo' => 'Contratos', 'modulo' => Modulo::Financeiro, 'rota' => 'contratos.index'],
                ],
            ],
            [
                'chave' => 'relatorios',
                'rotulo' => 'Relatórios',
                'icone' => 'relatorios',
                'estado' => 'fechado',
                'coluna_secundaria' => true,
                // Relatórios com valores ficam em módulo próprio (D45).
                'itens' => array_map(
                    fn (string $rotulo): array => [
                        'rotulo' => $rotulo,
                        'rota' => 'relatorios.show',
                        'parametros' => [array_search($rotulo, ['area' => 'Área', 'audiencias' => 'Audiências', 'advogado' => 'Advogado', 'cliente' => 'Cliente', 'estagiario' => 'Estagiário', 'indicacao' => 'Indicação', 'honorarios' => 'Honorários', 'impostos' => 'Impostos', 'tarefas' => 'Tarefas', 'atendimentos' => 'Atendimentos'], true)],
                        'modulo' => in_array($rotulo, ['Advogado', 'Cliente', 'Indicação', 'Honorários', 'Impostos'], true)
                            ? Modulo::RelatoriosFinanceiros
                            : Modulo::Relatorios,
                    ],
                    ['Área', 'Audiências', 'Advogado', 'Cliente', 'Estagiário', 'Indicação', 'Honorários', 'Impostos', 'Tarefas', 'Atendimentos'],
                ),
            ],
            [
                'chave' => 'configuracoes',
                'rotulo' => 'Configurações',
                'icone' => 'configuracoes',
                'estado' => 'fechado',
                'coluna_secundaria' => true,
                'itens' => [
                    ['rotulo' => 'Usuários', 'modulo' => Modulo::Configuracoes, 'rota' => 'usuarios.index'],
                    ['rotulo' => 'Permissões', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.permissoes'],
                    ['rotulo' => 'Sistema', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.listas.inicio', 'filhos' => ['Áreas', 'Tratamentos', 'Qualificações', 'Etiquetas', 'Equipes', 'Feriados']],
                    ['rotulo' => 'Integrações', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.integracoes.index', 'filhos' => ['OneDrive', 'OABs monitoradas', 'Conta Google', 'Inteligência Artificial']],
                    ['rotulo' => 'WhatsApp Business', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.whatsapp', 'filhos' => ['Atendentes', 'Tratamentos', 'Respostas']],
                    ['rotulo' => 'Fluxos de tarefas', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.fluxos', 'filhos' => ['Atendimento', 'Financeiro', 'Jurídico', 'Cliente']],
                    ['rotulo' => 'Aparência', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.aparencia'],
                    ['rotulo' => 'Importação do Astrea', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.importacao-astrea.index'],
                ],
            ],
        ];
    }
}
