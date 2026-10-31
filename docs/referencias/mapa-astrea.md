# Mapa do Astrea: referência para o Holocron

Documento de referência da exploração da interface do Astrea. Registra estrutura de menus, telas, filtros, campos e regras observadas. Não contém dados de pessoas, processos, clientes, valores ou contas reais.

Data da exploração: 29/10/2026. Conta de acesso: administrador do escritório.

## 1. Barra lateral (área de trabalho)

- Gestão kanban
- Agenda
- Workflows
- Contatos
- Atendimentos
- Processos e casos
- Publicações
- Financeiro
- Criação de peças (IA; tela de ativação de cortesia)
- Peças jurídicas (mesma tela de Criação de peças)
- Jurisprudência (chat de IA com histórico de conversas)
- Documentos
- Indicadores
- Alertas
- Suporte (central de ajuda externa; fora do escopo de mapeamento)

Não localizado na barra lateral: Migração. A rota existe (`migration-preview`), mas redireciona para a Área de trabalho para este usuário.

## 2. Barra superior

- Busca global (contato, processo ou tarefa). Resultados agrupados por tipo. Buscar por nome de contato abre a ficha; buscar por código de processo filtra a aba Processos da ficha.
- Adicionar (+): processo manual, processo por busca automática, caso, atendimento, tarefa, evento, prazo, audiência, contato.
- Cronômetro de timesheet: painel com botão de iniciar. Um cronômetro por usuário.
- Comentários: painel lateral com comentários e menções.
- Novidades: painel com abas Início, Notícias, Mensagens (contador) e Ajuda, e Tarefas (guias de primeiros passos com progresso).
- Administração: ícone de engrenagem. Abre as abas de administração.
- Menu do usuário: Meu perfil, Plano de uso, Sair.

## 3. Área de trabalho

Tela inicial com:
- Lista de tarefas (pendentes e atrasadas)
- Minhas atividades (contadores: concluídas, atrasadas, a vencer)
- Processos e casos (filtro por período)
- Estatísticas

## 4. Gestão kanban

- Colunas por status: A fazer, Fazendo, Concluído.
- Cards com etiqueta, número do processo, responsável, prazo e tipo.
- Filtros:
  - Período: hoje, amanhã, esta semana, este mês, próximos 7 dias, próxima semana, próximo mês, últimos 7 e 30 dias, outro período.
  - Atribuição ("Minhas atribuições").
  - Tipo: todas, tarefas, eventos, prazos, audiências.
  - Status: todas, concluídas, canceladas.
  - Etiquetas.
  - Busca.

## 5. Agenda

- Visões: em lista, por dia (grade das 7h às 19h), por semana (colunas de domingo a sábado, com atividades de dia inteiro), por mês (calendário).
- Filtros:
  - Período: hoje, amanhã, esta semana, este mês, próximos 7 dias, próxima semana, próximo mês, últimos 7 e 30 dias, personalizado.
  - Atribuição: três grupos com seleção múltipla. Atribuição (responsável, envolvido, criado por), equipes, pessoas.
  - Tipo: audiência, reunião, prazo, atividade.
  - Status: a acontecer, concluídas, canceladas, todos.
  - Etiquetas (com opção "Sem etiqueta").
  - Busca por atividade, contato, processo ou caso. Sugestões agrupadas por tipo.
- Botões superiores: atualizar, opções (importar atividades, exportar planilha), adicionar.
- Gerenciador de etiquetas: tabela com nome, cor e "mostrar em". Ações por linha.

Formulário de nova etiqueta:
- Campos: nome (obrigatório), cor (obrigatória, com pré-visualização), "mostrar em" (todos ou seleção de tipos).
- Tipos de seleção: processos e casos, publicação, contato, tarefa, evento, histórico manual, andamento automático, prazo, audiência.
- Ações: cancelar, salvar.

## 6. Contatos

- Índice alfabético.
- Busca.
- Filtros de notificações (todos) e tipo de notificação.
- Tabela: tipo, nome, telefone, e-mail, atividades.

Ficha do contato, abas:
- Cadastro: identificação, e-mail, telefone, endereço, dados complementares, dados bancários (conta, banco, agência e chave Pix). Campo sensível; não registrar valores.
- Documentos
- Atendimentos
- Processos (tabela: título, cliente/pasta, ação/foro, última movimentação; filtro de situação)
- Notificações

## 7. Atendimentos

- Lista com busca por assunto ou cliente.
- Filtro de situação: todos, em andamento, fechados.
- Cada item: data e assunto, cliente, situação, responsável, resumo.
- Botões: voltar, adicionar, imprimir.
- Ficha do atendimento: editor de texto com histórico em linha do tempo. Painel lateral com vínculos: pessoa, honorários, timesheets, documentos, tarefas e eventos. Campo de resposta e botão salvar.
- Conteúdo de atendimentos pode ter dados de saúde. Não registrar.

## 8. Processos e casos

- Lista com contador ("30 de 70", por exemplo), busca com etiquetas, filtro de situação (ativos, encerrados, todos), mostrar apensos.
- Colunas: título (com sigla e etiqueta de área), cliente/pasta, ação/foro, última movimentação.
- Botões: imprimir relatórios, exportar, atualizar, adicionar.

Ficha do processo:
- Cabeçalho: referência, número CNJ, parte, status, responsável, criado por.
- Ações: favorito, etiquetas, mais opções, voltar, adicionar.
- Abas:
  - Resumo: dados do processo (ação, número, valor da causa, valor de condenação, criado em, cliente, tribunal). Próximas atividades. Documentos. Últimos históricos.
  - Atividades: filtro de abertas e concluídas. Linha com tipo, descrição, etiquetas, prazo, responsável, comentários.
  - Histórico: linha do tempo por instância (1º grau, etc.), movimentações com ícone de origem e etiquetas.

## 9. Publicações

- Cards: não tratadas de hoje, tratadas hoje, descartadas hoje, não tratadas (total).
- Busca por processo ou termo.
- Filtros: período, status, responsável, tipo.
- Ações: imprimir, exportar, atualizar.
- Aviso de IA para triagem com "saiba mais".
- Tratar e descartar por publicação.

## 10. Documentos

- Lista com origem, documento e descrição, categoria, responsável, data de inserção.
- Busca.
- Botão adicionar documento.
- Ações por item: editar e excluir.

## 11. Financeiro

Abas: Lançamentos, Faturas, Fluxo de caixa, Configurações.

- Lançamentos: filtros Todos, a pagar / a receber, pagos e recebidos. Busca. Filtro de contas. Exportar, imprimir. Botão adicionar lançamento. Aviso de configurações pendentes.
- Faturas: subabas a faturar e emitidas.
- Fluxo de caixa: tabela por centro de custo, com filtro de centro de custo e navegação de período.
- Configurações:
  - Categorias: nome, cor, permite lançamento (sim ou não), status. Adicionar categoria.
  - Centros de custo: nome e status (ativo ou inativo). Adicionar centro de custo.
  - Contas: conta ou meio de pagamento, status, configuração (credenciada, não credenciada, indisponível), regra de faturas (só boletos emitidos, por exemplo). Adicionar conta.

## 12. Indicadores

Abas:
- Visão geral: atividades atrasadas do escritório, movimentação de processos e casos (filtros de período e tipo), processos e casos (filtros por situação).
- Gestão estratégica: gráfico radar de movimentação por responsável. Filtros de período, responsável e tipo.
- Indicadores pessoais: gráfico mensal de atividades concluídas sob responsabilidade do usuário, últimos 12 meses.

## 13. Alertas

Abas: importantes, todos, publicações, andamentos, processos, tarefas, agenda, financeiro, portal do cliente, integração, outros.

- Cada alerta: tipo (andamento recebido), número do processo, tribunal, quantidade de andamentos, importância.
- Ações: tratar andamentos, ver processo, exibir andamentos (expande a lista de movimentações), descartar alerta.
- Estado vazio: "Sua rotina está sendo produtiva".

## 14. Jurisprudência

- Chat de IA para pesquisa de precedentes e comparação entre tribunais.
- Cartões de exemplo: encontrar precedentes, comparar tribunais, verificar cabimento.
- Histórico de conversas à direita.
- Módulo pago ou com créditos (indicador de créditos na barra).

## 15. Workflows

- Estado vazio: "Você ainda não possui workflows". Botão criar workflow.

## 16. Administração

Abas: Escritório, Equipe, Acesso, Publicações, Modelos de documento, Integrações, Certificado digital, Segurança.

- Escritório: dados (nome, e-mail, endereço, site, CNPJ, área de atuação), dados de faturamento. Editável.
- Equipe: equipes por área (criminal, cível, trabalhista). Membros, status. Adicionar equipe.
- Acesso:
  - Usuários: busca, contador. Lista de usuários.
  - Clientes: busca, tabela (nome/e-mail, tipo de acesso, link de acesso simplificado, status). Adicionar acesso para cliente. Filtro de clientes ativos.
- Publicações (admin): advogados monitorados, diários oficiais monitorados, status, ações. Opção de receber publicações duplicadas.
- Modelos de documento: título, autor, data. Adicionar modelo.
- Integrações: envio de informações via WhatsApp (Conectar; Monitoramento com filtros de status e período; ativação paga).
- Certificado digital: lista vazia. Adicionar certificado. Oferta de compra de certificado A1 com desconto.
- Segurança: autenticação em dois fatores, com as opções "obrigatório para todos" e "opcional para todos". Está em opcional.

## 17. Meu perfil

Abas:
- Identificação: foto, nome, apelido, e-mail, alterar senha.
- Notificações: alertas por tipo (prazos, publicações, financeiro, processos, pagamentos, compromissos do dia), com envio por e-mail ou área de alertas.
- Agenda: fuso horário, exportação de agenda por período, importação de Google Calendar e de Apple Calendar ou Outlook.
- Segurança: autenticação em dois fatores (habilitar). Estado do usuário: desabilitado.

## 18. Plano de uso

- Plano e limites de uso: processos monitorados, usuários, mesas de captura de publicações, armazenamento (GB).
- Créditos adicionais (contratar): tradução de documentos com IA, geração de documentos com IA, envio de mensagens por WhatsApp.
- Valores e pagamento: plano, vencimento, valor, status. Forma de pagamento salva.
- Dados de cadastro do titular. Não registrar.

## 19. Criação de peças e Peças jurídicas

- Tela de ativação de cortesia gratuita de IA para criar peças jurídicas. Não ativada.

## 20. Observações para o Holocron

1. Segurança: o Astrea deixa o 2FA opcional no escritório. O Holocron exige 2FA obrigatório (CONTEXTO.md, seção 11). Decisão a manter.
2. Etiquetas: o Astrea separa etiqueta de área (cível, criminal) de etiqueta de tipo de ação, e limita onde cada etiqueta aparece ("mostrar em"). Avaliar para o Holocron.
3. Agenda: visões por dia, semana e mês, e filtros por período, atribuição, tipo, status e etiqueta. Não está no CONTEXTO.md de forma detalhada.
4. Kanban: não está no menu do CONTEXTO.md. Avaliar se entra na 0.1.
5. Alertas: centralizados por tipo, com ações de tratar e descartar. Estado vazio com mensagem positiva. Não está no CONTEXTO.md.
6. Publicações: triagem com cards de contagem e ações de tratar e descartar. Compatível com a fila de publicações do CONTEXTO.md.
7. Financeiro: separa lançamentos, faturas, fluxo de caixa e configurações (categorias, centros de custo, contas). O CONTEXTO.md não cobre faturas nem fluxo de caixa.
8. Jurisprudência e Criação de peças: módulos de IA com créditos. Alinhar com a decisão de IA do CONTEXTO.md (seção 12, fase 3).
9. Integrações: WhatsApp e agenda externa (Google, Apple, Outlook). Avaliar para a fase 2.
10. Plano de uso e créditos: o Astrea cobra por limites e créditos. Verificar com a decisão de cobrança já registrada.
11. Migração: item de menu sem tela acessível. Não tratar como requisito até confirmar.
12. Responsividade e PWA: não exploradas nesta sessão (a exploração foi feita em desktop).

## 21. Pendências de exploração

- Atendimentos: ficha e filtros completos.
- Publicações: abas e tratamento.
- Administração > Clientes: lista com registros.
- Detalhe de um alerta e suas ações por item.
- Novidades > Notícias.
- Kanban: detalhe de um card.
- Migração: tela de acesso.

## 22. Etiquetas: diferenças e o que foi feito (31/10/2026)

Observado na tela Etiquetas do Astrea (sem dados de clientes):

- Lista com colunas Nome, Mostrar em e ações Editar e Excluir. "Todos" é o valor padrão.
- Formulário: Etiqueta, Cor, Mostrar em (multiseleção) e Pré-visualização.
- Tipos de registro em "Mostrar em": Processos e casos, Publicação, Contato, Tarefa, Evento, Histórico manual, Andamento automático, Prazo e Audiência.
- Nomes de etiqueta agrupam áreas, pastas de cliente ou escritório, pessoas (responsáveis) e equipes.

Diferenças e situação no Holocron:

1. **Mostrar em:** implementado. Sem marcação vale para todos. Os formulários e filtros de Processo, Tarefa e Evento só oferecem as etiquetas válidas para o tipo, e o servidor recusa as demais.
2. **Tipo de etiqueta:** implementado (Geral, Área, Pasta ou escritório, Pessoa, Equipe). Só classifica a lista; não muda o que a etiqueta marca.
3. **Publicação, Contato, Caso, Histórico manual e Andamento automático:** aparecem como opções, mas as telas desses registros ainda não usam etiquetas.
4. **Prazo e Audiência:** têm modelo próprio, mas o formulário ainda não usa etiquetas.
5. **Pré-visualização:** o Astrea tem; o Holocron não.
6. **Criação rápida pelo formulário do registro:** a etiqueta nova é criada como Geral (todos os tipos). No Astrea, cor e "Mostrar em" são escolhidos na criação.
