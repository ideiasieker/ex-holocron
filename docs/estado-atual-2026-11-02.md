# Estado do Holocron em 02/11/2026

Registro para retomar o trabalho. Complementa `docs/checklist-finalizacao.md`, que é a lista viva.

## Ambientes

- Repositório local: `C:\Users\tomas\Documents\GitHub\holocron`, branch `develop`.
- Teste (`dev`): `holocron-dev.djuricadvocacia.com.br`. Publicado até o commit `4322466`.
- Local: commit `552a486` (docs do checklist), ainda não publicado.
- Produção (`prod`): não criada. Vai ser feita a partir da branch `main`, por pull request, depois da aprovação do teste.
- Suíte de testes: 594 passando.
- Migrações: todas rodadas no teste (76 aplicadas, nenhuma pendente).

## Feito nesta sessão (principais)

- **Comunicação por e-mail:** envio transacional pelo Gmail como `contato@djuricadvocacia.com`, configurado na tela Configurações › Integrações › E-mail transacional. Assunto sem prefixo, remetente com o nome do escritório, registro de cada envio na auditoria. Resumo diário para todos os e-mails do cadastro. Tela Configurações › Integrações › Disparos de e-mail, com ligado, destinatários, antecedência e textos de cada tipo, e modelos próprios com gatilho automático (audiência, evento, atendimento e cobrança de lançamentos em aberto ou atrasados).
- **Lembretes a clientes:** 24 horas antes de audiência, evento e atendimento, uma vez por cliente e horário. Falhas (cliente sem e-mail ou erro de envio) aparecem para o administrador com motivo e botão de reenvio.
- **Importação do Astrea:** correção aplicada no teste. Os 10.520 registros ligados a cadastros aparecem como aprovados.
- **Área de Trabalho:** painel de atrasos conta só tarefas em aberto com data passada (D-54). Bloco de atividades, minhas ou do escritório, com filtro por usuário.
- **Usuários:** cada usuário tem uma ficha de contato vinculada, com as mesmas abas da ficha de contato.
- **Exportação:** CSV, Excel, PDF, Word e impressão em todas as listas e nos relatórios. E-mails exportam só cabeçalhos e geram registro na auditoria.
- **Fichas:** processo com aba Financeiro, status do monitoramento DataJud e favoritos. Caso e processo mostram a gravação do atendimento de origem.
- **Modelos de documentos:** mantido o Word no OneDrive. Campos agrupados por Escritório, Cliente, Processo, Caso, Contrato e Data. Dados do escritório em Configurações › Escritório.
- **Financeiro:** pasta do OneDrive em Configurações › Financeiro. Extrato mensal por caixa e listagem de lançamentos, automático no dia 1º às 6h e pelo botão. Transferências entre caixas com aprovação do administrador. Remuneração de estagiários por lançamento de salário.
- **Google:** alerta de conflito de interesse marca só o contato. Google Agenda por botão e assinatura iCalendar. Meet criado automaticamente ao salvar atendimento virtual, com data futura. Busca do link da gravação a cada 30 minutos, de 24 horas a 14 dias depois da data agendada.

## Decisões registradas

- Sidebar areia por padrão (D36), com troca pela Aparência.
- Backup externo no Google Drive.
- Armazenamento só no OneDrive.
- Notificações de tela e e-mail não são entidades separadas.
- Alerta de conflito de interesse marca só o contato.
- Google Agenda por botão e assinatura, não por sincronização via API (D57).
- Avisos de prazo: um aviso ao responsável dois dias úteis antes (D55).
- Modelos de documentos continuam em Word.
- Centro de custo fica fora do escopo.
- Favoritos por usuário, em tabela própria.
- Dados do DataJud: a API pública não traz partes (verificado por consulta real em 02/11/2026). Envolvidos seguem sendo cadastrados à mão.

## Pendências

**Antes da produção**
- Estética e ajustes de exibição (seção F do checklist), a discutir com o administrador.
- Teste completo do Meet com gravação real (item 42). Pré-requisitos feitos: API ativada e conta reconectada.
- Preencher os dados do escritório em Configurações › Escritório e a pasta do financeiro em Configurações › Financeiro.
- Publicação na `main`: pull request, variáveis de produção, banco novo e backups (ver seção de produção do checklist).

**Pós-produção (seção G)**
- Criação de peças, jurisprudência e inteligência artificial.
- WhatsApp Business: cadastros e API.
- Mercado Pago: link de pagamento, preço dinâmico e webhook.
- Sugestões de IA para publicações.

## Observações para retomar

- A busca de gravação do Meet depende de a gravação estar ligada no Workspace (configuração do administrador da conta) e pode levar até 24 horas para aparecer.
- Existe um evento de teste "HOLOCRON-TESTE Meet automatico" na agenda da conta do escritório, para apagar pela agenda do Google.
- Não há senha, chave ou token neste documento. Credenciais ficam só no `.env` de cada ambiente (EasyPanel).
