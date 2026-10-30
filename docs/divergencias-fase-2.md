# Divergências da Fase 2

Diferenças entre o que foi implementado e os documentos de referência (`decisoes-v7`, `contexto-v0.2`, `modelo-dados-revisao-1.1` e `modelo-dados-v1.0`). Nada foi corrigido em silêncio: cada item tem a origem e quem decidiu.

Situação: **a revisar pelo administrador** (tarefa F2).

## Auditoria (B3)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 1 | Modelo 1.0, 6.1: tabela `log_auditoria` | `logs_auditoria` | Convenção do CLAUDE.md: tabelas no plural | Administrador, 30/10/2026 |
| 2 | Modelo 1.0, 6.1: `usuario_id` NOT NULL | `usuario_id` aceita nulo, com nova coluna `email_informado` | Tentativa de login falha pode não ter usuário (e-mail inexistente); ações do worker não têm usuário | Administrador, 30/10/2026 |
| 3 | Modelo 1.1, 6: lista de ações sem restauração | Ação `restaurar` incluída | Restauração é ação sensível do administrador (contexto 7.4) | Administrador, 30/10/2026 |
| 4 | Modelo 1.0, 6.1: `entidade_id` uuid | `entidade_id` bigint e nova coluna `entidade_codigo_publico` (uuid) | D01 trocou as chaves primárias para bigint, com `codigo_publico` nas entidades expostas | Consequência de D01 |
| 5 | Modelo 1.0, 6.1: sem ambiente | Nova coluna `ambiente` (`dev`, `prod`) | Banco de auditoria único para os dois ambientes | Administrador, 30/10/2026 (`infraestrutura-vps.md`) |
| 6 | Modelo 1.0, 6.1: `acao` enum | `acao` string(40), validada pelo enum `App\Enums\AcaoAuditoria` | Acrescentar uma ação não exige ALTER TABLE, que o usuário de auditoria não tem fora de migrações | Implementação |
| 7 | CLAUDE.md: toda entidade tem timestamps e campos de exclusão | `logs_auditoria` tem só `criado_em`, sem `updated_at` nem campos de exclusão | Registro imutável: só aceita inclusão | Implementação |
| 8 | Decisões complementares: ação `visualizar_email_alheio` | Incluída | Já prevista em `decisoes-complementares.md` (D26 a D28), ausente do modelo 1.1 | Documento complementar |

## Base das entidades (B1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 9 | Contexto 3.1: toda entidade tem `deleted_at`, `excluido_por`, `excluido_em`, `motivo_exclusao` | Exclusão sem motivo é bloqueada | O motivo só tem valor se for sempre preenchido | Implementação |
| 10 | Contexto 7.4: hard delete só com aprovação, via `solicitacoes_exclusao` | Ainda não bloqueado no código | Depende da tabela `solicitacoes_exclusao` (tarefa E7) | Pendente para E7 |

## Autenticação (C1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 11 | Documentos não definiam regra de senha | Mínimo de 8 caracteres, com pelo menos uma maiúscula e um caractere especial | Registrada como D29 | Administrador, 30/10/2026 |
| 12 | Documentos não definiam limite de tentativas | 5 tentativas erradas por e-mail e IP bloqueiam a entrada por 1 minuto | Registrada como D30 | Administrador, 30/10/2026 |
| 13 | Especificação 1: usuário "ativo" | Coluna `ativo` em `users`. Usuário inativo não entra, e a tentativa é auditada como falha | Registrada como D31 | Administrador, 30/10/2026 |
| 14 | CLAUDE.md: usar a tabela nativa `users` | Mantidas as colunas nativas em inglês (`name`, `email`, `password`) | Compatibilidade com a autenticação do Laravel | Implementação |
| 15 | Especificação: recuperação de senha exige código do autenticador | Recuperação só pelo link do e-mail. A entrada seguinte exige o 2FA | Registrada como D34 | Administrador, 30/10/2026 |

## Verificação em duas etapas (C2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 16 | Especificação: administrador habilita e desabilita 2FA por usuário. CLAUDE.md: 2FA obrigatório para todos | Obrigatório por padrão. O administrador pode dispensar ou zerar o 2FA de um usuário, com motivo e auditoria | Registrada como D33 | Administrador, 30/10/2026 |
| 17 | Documentos não definem quantos códigos de recuperação | 8 códigos, cada um vale uma vez, guardados só como hash bcrypt | Padrão de mercado | Implementação |
| 18 | Documentos não definem limite de tentativas do código | Mesmo limite do D30: 5 códigos errados bloqueiam por 1 minuto, com auditoria | Coerência com D30 | Implementação |
| 19 | Especificação: alteração de senha exige código do autenticador | Tela provisória em `/conta/senha`, que pede senha atual e código | A tela definitiva de perfil entra na Fase 3 | Implementação |
| 20 | Gerar novos códigos de recuperação e zerar o 2FA de quem perdeu o celular | Telas provisórias: `/conta/seguranca` (usuário) e `/usuarios` (administrador) | O cadastro completo de usuários entra na Fase 3 | Administrador, 30/10/2026 |
| 21 | Especificação: política global de 2FA configurável | Não implementada. Só a dispensa por usuário (D33) | O administrador pediu a dispensa por usuário | A confirmar |
| 22 | Documentos não definem o perfil padrão de um usuário novo | Coluna `perfil` com os seis papéis, padrão `atendimento`. O perfil foi criado antes do C4 porque as telas do administrador precisam dele | Perfil com menos acesso como padrão | Implementação, a confirmar no C4 |

## Layout base (D1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 23 | Especificação 4.3: logo em PNG, sem alteração, com fundo preto fundido à sidebar | A logo recebida (`public/images/logo-holocron-claro.png`) tem texto escuro, para fundo claro: entra na tela de entrada, dentro do cartão branco. A sidebar mostra o nome em texto até chegar a versão para fundo escuro, que o layout usa sozinho quando salva em `public/images/logo-holocron.png` | Texto escuro some no preto, e a logo não pode ser alterada | Aguardando a versão para fundo escuro |
| 24 | Especificação 4.2: "sans-serif geométrica humanista", sem nome de fonte | Yantramanav (pesos 400, 500 e 700), servida pelo build, sem chamada externa | Escolha do administrador | Administrador, 30/10/2026 |
| 25 | Especificação 5: menu com 7 grupos | Acrescentado o item "Início" no topo do menu | Volta para a página inicial; o estado inicial continua com 18 linhas | Implementação |
| 26 | Especificação 5: Relatórios e Configurações abrem em coluna secundária | Painel branco, ao lado da sidebar, um de cada vez. Os subgrupos de Configurações aparecem como linha de apoio sob cada item | A especificação não detalha o visual da coluna | Implementação |
| 27 | Especificação 5: menu com os módulos do sistema | Itens de módulos sem permissão (D35) somem do menu. Itens sem tela pronta abrem a página "em construção" | Coerência com a matriz de permissões | Implementação |
| 28 | Stack do CLAUDE.md inclui Alpine.js | Alpine.js instalado agora (`alpinejs` no package.json) | Primeira tela que precisa dele | Stack definida no CLAUDE.md |
