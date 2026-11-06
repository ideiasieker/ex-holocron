<?php

namespace App\Support;

use App\Enums\Modulo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Menu lateral (especificação funcional, seção 5).
 *
 * - "aberto": mostra os subitens por padrão.
 * - "fechado": mostra só a linha do grupo até o usuário abrir.
 * - "unico": item sem filhos.
 * - coluna_secundaria: os itens abrem numa coluna ao lado da sidebar.
 *
 * Cada item informa o módulo de permissão (D35), o ícone e, quando tem, os subitens
 * (cada um com rótulo e ícone). Itens de módulos que o usuário não acessa somem do menu.
 * Itens sem tela pronta apontam para a página "em construção".
 */
class Menu
{
    /**
     * @return list<array{chave: string, rotulo: string, icone: string, estado: string, coluna_secundaria: bool, itens: list<array{rotulo: string, icone: string, url: string, rota: ?string, filhos: list<array{rotulo: string, icone: string}>}>}>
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
                    'icone' => $item['icone'],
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
    public static function totalDeItens(): int
    {
        return array_sum(array_map(
            fn (array $grupo): int => $grupo['estado'] === 'unico' ? 0 : count($grupo['itens']),
            self::definicao(),
        ));
    }

    /**
     * Ícone de um item do menu (o nome do ícone vem declarado na definição).
     *
     * @param  array<string, mixed>  $item
     */
    public static function iconeDoItem(array $item): ?string
    {
        return $item['icone'] ?? null;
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
     * Todos os ícones usados pelo menu, de itens e de subitens (para conferência).
     *
     * @return list<string>
     */
    public static function iconesUsados(): array
    {
        $icones = [];

        foreach (self::definicao() as $grupo) {
            $icones[] = $grupo['icone'];

            foreach ($grupo['itens'] as $item) {
                $icones[] = $item['icone'] ?? '';

                foreach ($item['filhos'] ?? [] as $filho) {
                    $icones[] = $filho['icone'] ?? '';
                }
            }
        }

        return $icones;
    }

    /**
     * @return list<array<string, mixed>>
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
                    ['rotulo' => 'Agenda', 'icone' => 'agenda', 'modulo' => Modulo::Agenda, 'rota' => 'agenda.index'],
                    ['rotulo' => 'Contatos', 'icone' => 'pessoa', 'modulo' => Modulo::Contatos, 'rota' => 'contatos.index'],
                    ['rotulo' => 'Mensagens', 'icone' => 'mensagem', 'rota' => 'mensagens.index'],
                    ['rotulo' => 'Tarefas', 'icone' => 'tarefa', 'modulo' => Modulo::Tarefas, 'rota' => 'tarefas.index'],
                    ['rotulo' => 'Notificações', 'icone' => 'sino', 'rota' => 'notificacoes.index'],
                ],
            ],
            [
                'chave' => 'documentos',
                'rotulo' => 'Documentos',
                'icone' => 'documentos',
                'estado' => 'fechado',
                'itens' => [
                    ['rotulo' => 'Arquivos', 'icone' => 'pasta', 'modulo' => Modulo::Documentos, 'rota' => 'arquivos.index'],
                    ['rotulo' => 'Gerador', 'icone' => 'contrato', 'modulo' => Modulo::Financeiro, 'rota' => 'contratos.index'],
                    ['rotulo' => 'Modelos', 'icone' => 'modelo', 'modulo' => Modulo::Modelos, 'rota' => 'documentos.modelos'],
                    ['rotulo' => 'Criador de Peças', 'icone' => 'peca', 'modulo' => Modulo::Modelos, 'rota' => 'documentos.posterior', 'parametros' => ['criador-de-pecas']],
                    ['rotulo' => 'Jurisprudência', 'icone' => 'jurisprudencia', 'rota' => 'documentos.posterior', 'parametros' => ['jurisprudencia']],
                    ['rotulo' => 'Inteligência Artificial', 'icone' => 'ia', 'rota' => 'documentos.posterior', 'parametros' => ['inteligencia-artificial']],
                ],
            ],
            [
                'chave' => 'juridico',
                'rotulo' => 'Jurídico',
                'icone' => 'juridico',
                'estado' => 'aberto',
                'itens' => [
                    ['rotulo' => 'Atendimento', 'icone' => 'atendimento', 'modulo' => Modulo::Atendimento, 'rota' => 'atendimentos.index'],
                    ['rotulo' => 'Clientes', 'icone' => 'pessoa', 'modulo' => Modulo::Clientes, 'rota' => 'clientes.index'],
                    ['rotulo' => 'Processos', 'icone' => 'processo', 'modulo' => Modulo::Processos, 'rota' => 'processos.index'],
                    ['rotulo' => 'Publicações', 'icone' => 'publicacao', 'modulo' => Modulo::Publicacoes, 'rota' => 'publicacoes.index'],
                ],
            ],
            [
                'chave' => 'prazos-audiencias',
                'rotulo' => 'Prazos e Audiências',
                'icone' => 'prazos',
                'estado' => 'unico',
                'itens' => [
                    ['rotulo' => 'Prazos e Audiências', 'icone' => 'relogio', 'modulo' => Modulo::PrazosAudiencias, 'rota' => 'prazos-audiencias.index'],
                ],
            ],
            [
                'chave' => 'financeiro',
                'rotulo' => 'Financeiro',
                'icone' => 'financeiro',
                'estado' => 'fechado',
                'itens' => [
                    ['rotulo' => 'Livro Caixa', 'icone' => 'caixa', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.livro-caixa'],
                    ['rotulo' => 'Honorários', 'icone' => 'honorario', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.honorarios'],
                    ['rotulo' => 'Meus pagamentos', 'icone' => 'honorario', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.meus-pagamentos'],                    ['rotulo' => 'Lançamentos', 'icone' => 'lancamento', 'modulo' => Modulo::Financeiro, 'rota' => 'financeiro.lancamentos'],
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
                        'icone' => 'grafico',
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
                    ['rotulo' => 'Usuários', 'icone' => 'usuario', 'modulo' => Modulo::Configuracoes, 'rota' => 'usuarios.index'],
                    ['rotulo' => 'Permissões', 'icone' => 'chave', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.permissoes'],
                    ['rotulo' => 'Authenticator', 'icone' => 'cofre', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.authenticator.index'],
                    [
                        'rotulo' => 'Sistema',
                        'icone' => 'engrenagem',
                        'modulo' => Modulo::Configuracoes,
                        'rota' => 'configuracoes.listas.inicio',
                        'filhos' => [
                            ['rotulo' => 'Áreas', 'icone' => 'area'],
                            ['rotulo' => 'Tratamentos', 'icone' => 'tratamento'],
                            ['rotulo' => 'Qualificações', 'icone' => 'qualificacao'],
                            ['rotulo' => 'Etiquetas', 'icone' => 'etiqueta'],
                            ['rotulo' => 'Equipes', 'icone' => 'equipe'],
                            ['rotulo' => 'Feriados', 'icone' => 'calendario'],
                        ],
                    ],
                    [
                        'rotulo' => 'Integrações',
                        'icone' => 'conexao',
                        'modulo' => Modulo::Configuracoes,
                        'rota' => 'configuracoes.integracoes.index',
                        'filhos' => [
                            ['rotulo' => 'OneDrive', 'icone' => 'nuvem'],
                            ['rotulo' => 'OABs monitoradas', 'icone' => 'juridico'],
                            ['rotulo' => 'Conta Google', 'icone' => 'conta'],
                            ['rotulo' => 'Inteligência Artificial', 'icone' => 'ia'],
                        ],
                    ],
                    [
                        'rotulo' => 'WhatsApp Business',
                        'icone' => 'whatsapp',
                        'modulo' => Modulo::Configuracoes,
                        'rota' => 'configuracoes.whatsapp',
                        'filhos' => [
                            ['rotulo' => 'Atendentes', 'icone' => 'pessoa'],
                            ['rotulo' => 'Tratamentos', 'icone' => 'tratamento'],
                            ['rotulo' => 'Respostas', 'icone' => 'resposta'],
                        ],
                    ],
                    [
                        'rotulo' => 'Fluxos de tarefas',
                        'icone' => 'fluxo',
                        'modulo' => Modulo::Configuracoes,
                        'rota' => 'configuracoes.fluxos',
                        'filhos' => [
                            ['rotulo' => 'Atendimento', 'icone' => 'atendimento'],
                            ['rotulo' => 'Financeiro', 'icone' => 'financeiro'],
                            ['rotulo' => 'Jurídico', 'icone' => 'juridico'],
                            ['rotulo' => 'Cliente', 'icone' => 'pessoa'],
                        ],
                    ],
                    ['rotulo' => 'Financeiro', 'icone' => 'financeiro', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.financeiro.index'],
                    ['rotulo' => 'Escritório', 'icone' => 'aparencia', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.escritorio.index'],
                    ['rotulo' => 'Aparência', 'icone' => 'aparencia', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.aparencia'],
                    ['rotulo' => 'Importação do Astrea', 'icone' => 'importacao', 'modulo' => Modulo::Configuracoes, 'rota' => 'configuracoes.importacao-astrea.index'],
                ],
            ],
        ];
    }
}
