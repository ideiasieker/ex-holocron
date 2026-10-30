# Decisões complementares — Mensagens, e-mail e acesso

Complementa o `decisoes-v7.docx`. Numeração a partir de D26, sem conflito com D01 a D25.

## D26 — Visibilidade de e-mails pelo administrador
O administrador pode visualizar qualquer mensagem ou e-mail do sistema, de qualquer usuário.
- Cada visualização de e-mail alheio grava registro na auditoria, com usuário, data, hora e e-mail acessado.
- Essa exceção não se estende a advogados, estagiários, financeiro ou atendimento: cada um vê apenas o próprio alias.

## D27 — Vínculo de mensagens e e-mails a processo
Qualquer mensagem, interna ou e-mail, pode ser vinculada a um processo.
- O vínculo é feito pelo usuário.
- Como apoio, o sistema pode sugerir o processo quando encontrar um número CNJ no assunto ou no corpo do e-mail. A sugestão nunca é aplicada sem confirmação do usuário, seguindo a regra de D15.
- Uma mensagem ou e-mail pode ficar sem processo vinculado.
- O vínculo vale para Internas e E-mail (Recebidos e Enviados).

## D28 — Módulo Mensagens
O módulo Mensagens tem duas abas:
- **Internas:** mensagens entre usuários do sistema.
- **E-mail:** pastas Recebidos, Enviados e Lixeira.
  - Recebidos: e-mails recebidos nos aliases do usuário, sincronizados por IMAP.
  - Enviados: cópia gravada pelo próprio sistema no momento do envio, porque o SMTP não guarda cópia.
  - Lixeira: exclusão lógica (soft delete), conforme a regra geral de exclusão.
- Recebidos e Enviados são agrupados por conversa (thread), usando `Message-ID` e `In-Reply-To`.
- Cada usuário vê apenas os próprios e-mails (D32 do núcleo de dados), exceto o administrador (D26).

## D29 — Regra de senha
Decidida pelo administrador em 30/10/2026.
- No mínimo 8 caracteres.
- Pelo menos uma letra maiúscula.
- Pelo menos um caractere especial (por exemplo: ! @ # $ %).
- Vale para criação, troca e redefinição de senha.

## D30 — Limite de tentativas de entrada
Decidida pelo administrador em 30/10/2026.
- 5 tentativas erradas, pelo mesmo e-mail e IP, bloqueiam a entrada por 1 minuto.
- Cada tentativa errada é registrada na auditoria (D14), inclusive com e-mail inexistente.

## D31 — Usuário inativo
Decidida pelo administrador em 30/10/2026.
- O administrador ativa e desativa usuários (coluna `ativo` em `users`).
- Usuário inativo não entra no sistema, mesmo com a senha correta.
- A tentativa de entrada de um usuário inativo é registrada na auditoria como tentativa falha.

## Impacto no modelo e nas tarefas (D26 a D28)
- Mensagens internas: incluir `processo_id` (nullable), com o mesmo comportamento de e-mail.
- `emails_sincronizados`: incluir `direcao` (recebido ou enviado), `alias_id`, `usuario_id`, `thread_id`, `processo_id` (nullable) e `lixeira` (soft delete).
- Tabela de auditoria: incluir a ação `visualizar_email_alheio`.
- Tarefas da Fase 2 (bloco E7) e Fase 4 (integração Webmail) devem ser atualizadas para refletir estas decisões.
