# Complemento do mapa do Astrea

Complementa `referencia/mapa-astrea.md`. Sem dados de pessoas, processos, contas ou valores reais.

## Pendências fechadas

- **Atendimentos:** lista com filtro de situação (todos, em andamento, fechados). Ficha com editor de texto, linha do tempo e painel de vínculos (pessoa, honorários, timesheets, documentos, tarefas e eventos).
- **Kanban, detalhe de card:** janela de tarefa com tipo, título, data, processo, responsável, quadro, coluna, criado por e prioridade. Abas Atividades, Checklist, Comentários e Histórico de alterações.
- **Alertas, detalhe:** "Exibir andamentos" expande a movimentação de cada processo, com data, descrição, estrela de importante e menu por item.
- **Novidades:** Início, Notícias, Mensagens (com contador), Ajuda e Tarefas. Conteúdo de mensagens não registrado.
- **Publicações:** só tela principal, sem abas. Tratar e descartar são ações por publicação.
- **Histórico do N203.2:** visitado. Mesma estrutura do N123.2: um cartão de 1º grau e linha do tempo de andamentos, sem tags de tarefa.

## Processos e casos

- **Lista:** colunas Título (número CNJ, tag de área e tag de fase), Cliente/Pasta, Ação/Foro e Última movimentação. Filtro de situação (Ativos, Encerrados, Todos), busca por texto e tags, e chip de filtro (ex.: "Pasta: ...").
- **Busca por pasta:** o campo sugere "Pasta <código>". Ao selecionar, vira chip. É preciso remover o chip anterior antes de buscar outra pasta.
- **Detalhe:** cabeçalho com título, tag de área, número, pasta, cliente, status, responsável e criado por. Ações: voltar, favoritar, etiquetar, mais opções e "+".
- **Abas:** Resumo, Atividades (com contador) e Histórico.
- **Resumo:** Dados do processo (número com "Copiar", valor da causa, valor de condenação, distribuição, criação, parte com tag "Cliente principal"), Últimos históricos, Recursos e desdobramentos, Apensos, Próximas atividades (tipos Tarefa, Evento, Prazo e Audiência), Documentos e Atendimentos (com ações de adicionar), e Honorários, Despesas e Timesheet com totais faturado, a faturar e total lançado.
- **Atividades:** filtro de abertas e concluídas. Cada item: tipo, checkbox, título, data-limite, status, tags e responsável.

## Estruturas observadas: recurso e agravo

- **Recurso inominado (caso N101):** o 2º grau aparece como cartão próprio no histórico, com número, classe, data de distribuição e status. O 1º grau fica colapsado com a própria linha do tempo. O cabeçalho mostra o número da instância principal.
- **Agravo de instrumento (caso N123.2):** processo separado, com pasta e ficha próprias, status "Ativo 1º Grau". Sem cartão de grau superior.
- **Recurso especial (caso N123.2, mesmo processo):** remessa ao STJ, publicação e decisão de admissão aparecem como andamentos no 1º grau. Sem cartão de grau superior.
- **Regra em aberto:** recurso como instância própria (grau, classe, número) ou como andamento. O Astrea usa os dois modos.

## Contatos

- **Tipos observados:** Pessoa física e Pessoa jurídica.
- **Tag de papel:** "Usuário" (também usuário do sistema) ou "Cliente". A pessoa física de referência é Usuário. A pessoa jurídica de referência é Cliente.
- **Ficha de pessoa física:** abas Cadastro, Documentos, Atendimentos, Processos e Notificações.
  - Cadastro: foto, apelido, nascimento, estado civil, etiquetas, e-mail, WhatsApp, site, endereço residencial e documentos (CPF, RG, CTPS, PIS, título de eleitor, CNH, passaporte e certidão de reservista).
  - Documentos: lista com busca e colunas de tipo, descrição, inclusão, responsável e validade.
  - Atendimentos: estado vazio com "Adicionar atendimento".
  - Processos: lista de processos e casos do contato.
  - Notificações: tabela (Tipo, Email, Enviado) e botão "Adicionar".
- **Ficha de pessoa jurídica (cliente):** mesma base, com abas adicionais **Despesas**, **Honorários** e **Timesheets**. Ficha do cliente (aba Dados) tem Origem, Atividade econômica, nome do pai, nome da mãe, naturalidade, nacionalidade, bloco bancário (banco, agência, conta, chave Pix) e "Contato falecido?". Os campos de filiação aparecem mesmo na PJ, o que indica formulário compartilhado sem adaptação ao tipo.
- **Relação pasta-contato:** a pasta (ex.: N101) é a referência interna do cliente. O processo mostra o contato como cliente e a pasta como código.

## Financeiro

- **Lançamentos:** lista do mês com saldo anterior, tipo (entrada ou saída), recebido de/pago para, descrição, categoria, boleto, valor e status de pago. Filtros: Todos, A pagar/A receber e Pagos e recebidos. Seletor de contas (3 contas). Navegação por mês e botão "Adicionar lançamento".
- **Faturas:** submenu "A faturar" (lista de clientes com totais de despesas, honorários, timesheet e total). Também tem submenu "Emitidos" (não visitado).
- **Fluxo de caixa:** tabela por categoria com colunas por mês (saldo anterior, entradas, saídas, saldo). Filtro de texto e de categoria, e navegação por período.
- **Configurações:**
  - Categorias: 11 personalizadas, com coluna "Permite lançamento" e status.
  - Centros de custo: 25 itens, com status ativo ou inativo.
  - Contas: lista com status, configuração de cobrança (Asaas: credenciada, não credenciada ou indisponível) e emissão de boletos (só boletos emitidos ou inativo).
  - Aviso de emissão de boletos pelo Asaas, com link para credenciamento.

## Indicadores

- **Visão geral:** atividades atrasadas (prazos, audiências, eventos e tarefas), movimentação de processos com e sem andamento, e processos ativos, cadastrados ou encerrados nos últimos três meses. Cada bloco tem filtro e horário de atualização.
- **Gestão estratégica:** movimentação por responsável (radar com e sem movimentação) e atividades a concluir por responsável.
- **Indicadores pessoais:** atividades concluídas por mês e tipo (prazos, audiências, eventos, tarefas).

## Documentos

- **Lista:** 30 documentos, com origem (ícone de tarefa, marcação ou arquivo), descrição com "Fazer:" (tarefa, pessoa, processo e observação), caso ou cliente, responsável e última edição. Filtro de texto e botão "Adicionar documento" com menu de tipos.
- Arquivos não abertos (contêm dados de clientes).

## Criação de peças (IA)

- **Estado atual:** bloqueado. Tela com "Ativar cortesias gratuitas". Não ativado, porque ativa serviço.
- A ativação libera a funcionalidade para todo o escritório. Decisão do usuário.

## Jurisprudência (IA)

- **Chat:** campo de conversa com exemplos prontos (encontrar precedentes, comparar tribunais, fundamentar pedido, verificar cabimento).
- **Painel lateral:** busca e pesquisas recentes. Estado vazio.
- Não enviei perguntas.

## Workflows

- **Estado atual:** vazio, com "Criar workflow".
- **Formulário Novo workflow:** Dados do workflow (título e descrição), Atividades (adicionar atividade) e painel de prévia à direita. Cancelar e Salvar workflow. Cancelado sem salvar.

## Administração

- **Tabs:** Escritório, Equipes, Acesso (usuários e convites), Produtos do documento, Integrações, Certificado Digital e Sugestões.
- **Não há aba Clientes** nesta conta. A aba vista antes não aparece mais.

## Menu "+" da barra superior

Abre criação de registros (Processo manual, Processo por busca automática, Caso, Atendimento) e Tarefa, Evento, Prazo, Audiência, Contato. Todos cancelados sem salvar.

- **Processo por busca automática:** busca por número, com resultado para importação. Apenas visualizado.
- **Caso:** agrupador de processos ou assunto.
- **Atendimento manual:** registro com vínculo a pessoa.
- **Tarefa:** título, data, processo, responsável, quadro e coluna do Kanban.
- **Evento:** compromisso na agenda com data, hora e vínculos.
- **Prazo:** prazo processual com data e vínculo a processo. Validação com mensagem abaixo do campo.
- **Audiência:** modal com título, data e horário, modalidade (presencial, virtual ou híbrida), fórum, sala, endereço ou link, processo, responsáveis, observações, quadro e coluna do Kanban.
- **Contato:** página própria com Pessoa física ou jurídica e abas Informações pessoais, Complementares e Documentação. Saída pelo menu lateral, porque o Cancelar da aba Documentação não fechou a tela.

## Pendências que restam

- **Migração:** redireciona para a Área de trabalho para este usuário. Não tratar como requisito até confirmar.
- **Suporte e links externos:** fora do escopo.
- **Financeiro > Faturas > Emitidos:** não visitado.
- **Contatos:** aba de Despesas, Honorários e Timesheets da PJ com conteúdo, não visitada em detalhe.
- **Criação de peças:** só bloqueio visto. Fluxo de IA não testado.

## Observações para o Holocron

- **Cadastro por tipo:** separar campos de pessoa física e pessoa jurídica. O Astrea mostra campos de PF no formulário de PJ.
- **Dados bancários, chave Pix e bloco de cobrança:** tratar como dados sensíveis, com acesso restrito e criptografia.
- **Cliente PJ com financeiro:** Despesas, Honorários e Timesheets no cadastro do cliente, ligados à cobrança e ao controle de horas.
- **"Contato falecido?":** exige regra de bloqueio de comunicações e de tratamento de herdeiros.
- **Papéis de contato:** Usuário e Cliente são papéis, não tipos exclusivos. Modelar como papéis.
- **Recurso:** decidir entre instância própria (grau, classe, número) ou andamento.
- **Agravo:** processo separado, com pasta própria.
- **Financeiro:** categorias configuráveis com permissão de lançamento; centros de custo com status; contas com integração de cobrança por provedor externo (Asaas).
- **Indicadores:** painéis por escritório, por responsável e pessoais, com filtros de período.
- **Criação de peças e Jurisprudência:** módulos de IA com ativação por escritório. Avaliar no CONTEXTO.md, fase posterior à 0.1.
- **Workflows:** modelo de atividades encadeadas. Avaliar com o Kanban.
- **Tarefa com checklist:** avaliar para o modelo de tarefas (CONTEXTO.md seção 8).
- **Alertas com andamentos expansíveis:** avaliar para Notificações (CONTEXTO.md).
- **Mensagens internas no painel global:** compatível com CONTEXTO.md seção 9.
- **Audiência ligada ao Kanban:** avaliar para a agenda do Holocron.
