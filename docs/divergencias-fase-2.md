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
| 11 | Documentos não definem regra de senha | Mínimo de 10 caracteres, com letras e números. Em produção, recusa senhas que já apareceram em vazamentos conhecidos | Escritório guarda dados sigilosos de clientes | Implementação, a confirmar |
| 12 | Documentos não definem limite de tentativas | 5 tentativas erradas por e-mail e IP bloqueiam a entrada por 1 minuto | Proteção contra adivinhação de senha | Implementação, a confirmar |
| 13 | Especificação 1: usuário "ativo" | Coluna `ativo` em `users`. Usuário inativo não entra, e a tentativa é auditada como falha | Administrador ativa e desativa usuários (especificação, seção de segurança) | Implementação |
| 14 | CLAUDE.md: usar a tabela nativa `users` | Mantidas as colunas nativas em inglês (`name`, `email`, `password`) | Compatibilidade com a autenticação do Laravel | Implementação |
| 15 | Especificação: recuperação de senha exige código do autenticador | Ainda não exige | Depende do 2FA (tarefa C2) | Pendente para C2 |
