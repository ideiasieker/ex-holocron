# Divergências da Fase 3

Diferenças entre o que foi implementado nas páginas do menu e os documentos de referência. Nada foi corrigido em silêncio: cada item tem a origem e quem decidiu. Itens "Implementação" são escolhas técnicas que aguardam o aceite do administrador. Blocos A e B (B1 a B4) revisados e aceitos em 30/10/2026.

## Contatos e Clientes (bloco A)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 1 | Especificação 8.1: telefones, e-mails e endereços múltiplos (divergência 43 da Fase 2) | Tabelas `contato_telefones`, `contato_emails` e `contato_enderecos`, com um item principal em cada. O e-mail, o telefone e o WhatsApp únicos de `contatos` foram movidos para elas | Uma fonte só para cada dado | Aceita pelo administrador, 30/10/2026 |
| 2 | Especificação 8.1: dados complementares e documentação | Colunas novas em `contatos`. A flag de falecido é marcada sozinha quando há data de óbito | — | Aceita pelo administrador, 30/10/2026 |
| 3 | Especificação 8.8: busca contínua nas listas, sem Enter | A lista recarrega a página 300 ms depois da última tecla, a partir do 2º caractere, mantendo filtros e ordem | Regra "toda ação recarrega a página" | Aceita pelo administrador, 30/10/2026 |
| 4 | Especificação 8.7: CEP com busca de endereço | Consulta ao ViaCEP feita pelo navegador. Só o CEP sai do sistema. Se falhar, o endereço é digitado à mão | Serviço público e gratuito; não exige chave | Aceita pelo administrador, 30/10/2026 |
| 5 | Núcleo D-100: responsável pelo espólio cadastrado na ficha do falecido | Escolhe um contato existente ou digita o nome, e o sistema cria o contato só com o nome | Cadastro completo do responsável fica para a ficha dele | Aceita pelo administrador, 30/10/2026 |
| 6 | Especificação 8.1: abas Documentos e Notificações na ficha | Documentos mostra aviso até a ligação com o OneDrive (Fase 4). Notificações mostra os avisos do próprio usuário sobre o contato | Notificações são pessoais | Aceita pelo administrador, 30/10/2026 |
| 7 | Núcleo D-17a: alerta de conflito de interesse | Fica para a tela de Processos (B3), onde os vínculos são criados | — | Feito no B3, ver item 25 |
| 8 | Núcleo D-92: aviso de contato sem CPF ou CNPJ "permanece até o preenchimento" | O aviso vai aos administradores; ao preencher o documento, ele é marcado como lido | — | Aceita pelo administrador, 30/10/2026 |
| 9 | Especificação 8.7: pessoa jurídica em maiúsculas | Pessoa física em Title Case com partículas em minúsculas. Pessoa jurídica (razão social e nome fantasia) fica exatamente como digitada | Decisão do administrador | D53, administrador, 30/10/2026 |

## Atendimento (bloco B1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 10 | Núcleo D-77: o agendamento é um Evento na Agenda, vinculado ao atendimento | Botão "Agendar" na ficha do atendimento cria o evento ligado a ele | — | Feito no C3 (D56) |
| 11 | Núcleo D-79 e especificação 8.1: link do Meet carregado automaticamente e vídeo anexado | Campo do link do Meet, botão "Criar reunião no Meet" (abre meet.google.com/new) e botão "Entrar no Meet" na ficha. O link da gravação é colado à mão. O automático vem com a integração Google (Fase 4) | Integração Google é da Fase 4 | Aceita pelo administrador, 30/10/2026 |
| 12 | Núcleo D-80: aviso "48 horas depois, só em dias úteis" | Aviso ao administrador 2 dias úteis depois da hora do atendimento, uma vez só, conferido de hora em hora e só em dia útil. Vale para atendimento virtual sem link da gravação. Sai dos não lidos quando o link é preenchido. Feriados estaduais e municipais ainda não contam | Leitura de "48 horas em dias úteis" como 2 dias úteis | Aceita pelo administrador, 30/10/2026 |
| 13 | Núcleo D-81: tarefa sugerida ao salvar | Ao registrar, a ficha abre com a sugestão: "Retorno do atendimento de (contato)", data em 2 dias úteis, responsáveis do atendimento, lista "Atendimentos". Na edição, a sugestão volta só se o atendimento ainda não tem tarefa. "Agora não" dispensa | Sugestão sem obrigar | Aceita pelo administrador, 30/10/2026 |
| 14 | Núcleo D-83: envio por WhatsApp ou e-mail, completo ou por campo, com registro | O usuário escolhe as partes (honorários, forma de pagamento, condições, documentos ainda não recebidos) e o canal. O sistema registra o envio e abre o WhatsApp Web (wa.me) ou o programa de e-mail com o texto pronto. O envio direto pelo sistema (WhatsApp Business, e-mail) vem na Fase 4 | Integrações são da Fase 4; wa.me é o envio manual previsto na especificação 8.2 | Aceita pelo administrador, 30/10/2026 |
| 15 | Núcleo D-86: proposta versionada | Cada mudança é uma versão nova. Versões não são editadas nem excluídas. Depois do aceite não há novas versões | Guarda a enviada e a aceita sem sobrescrever | Aceita pelo administrador, 30/10/2026 |
| 16 | Núcleo D-87: aceite cria o caso | Qualquer versão pode ser aceita, uma vez só. O aceite exige permissão de criar casos, preenche o resultado "Caso aberto" quando vazio e grava um registro | — | Aceita pelo administrador, 30/10/2026 |
| 17 | Especificação 8.1: o campo financeiro alimenta a geração do contrato | Os dados ficam prontos na proposta aceita. A geração do contrato fica para Documentos (bloco G) | — | Pendente para G |
| 18 | Convenção: toda coluna de busca tem índice | A descrição do atendimento é texto longo; no MySQL o índice é de prefixo (191 caracteres) | Limite do MySQL para texto | Aceita pelo administrador, 30/10/2026 |

## Casos (bloco B2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 19 | Núcleo D-73: envolvidos vindos da consulta pública do processo | Por enquanto só a entrada manual. A consulta pública vem com o DataJud (Fase 4) | Integração é da Fase 4 | Pendente para a Fase 4 |
| 20 | D40: histórico registra a abertura e a conversão | Também registra mudança de situação e inclusão ou retirada de envolvido, com autor, data e hora | Histórico completo do caso | Aceita pelo administrador, 30/10/2026 |
| 21 | Núcleo D-68: caso tem pelo menos um contato | O caso não fica sem cliente: retirar o último cliente é bloqueado. Se o principal sai, o próximo cliente passa a principal | O cliente principal recebe as comunicações | Aceita pelo administrador, 30/10/2026 |
| 22 | D17: a regra de rateio é escolhida em campo próprio | Escolhida na edição do caso por Administrador, Advogado Principal ou Financeiro (D51). Ao escolher, vale para os honorários do caso ainda sem regra e o aviso de regra pendente sai dos não lidos. Escolhida, não volta a ficar pendente. Os demais veem só "Escolhida" ou "Pendente" | Regras visíveis só a quem as gere | Aceita pelo administrador, 30/10/2026 |
| 23 | D39: conversão em processo | A conversão pede tipo, número CNJ (judicial), área (obrigatória no processo), tribunal, instância, órgão julgador, distribuição, tipo de ação e valor da causa. Exige permissão de criar processos. O link para a ficha do processo entra no B3 | — | Aceita pelo administrador, 30/10/2026 |
| 24 | Núcleo D-75: situações do caso | O caso nasce Aberto; a situação muda na edição | — | Aceita pelo administrador, 30/10/2026 |

## Processos (bloco B3)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 25 | Núcleo D-17 e D-17a: contato cliente e parte contrária gera alerta que lista os processos, sem bloquear | A lista de qualificações tem "Cliente" e os termos usados pelos tribunais, cada um com o seu polo (Autor, Requerente, Exequente, Reclamante, Impetrante, Embargante, Apelante, Agravante, Recorrente, Querelante, Notificante no ativo; Réu, Requerido, Executado, Reclamado, Impetrado, Autoridade coatora, Embargado, Apelado, Agravado, Recorrido, Querelado, Notificado no passivo). O polo do cliente é escolhido ao abrir o processo ou caso e pode ser trocado na lista de partes; se vazio, vale o polo do termo do próprio cliente no registro (ex.: Cliente e Réu). Parte contrária é quem está no polo oposto ao do cliente; com o polo do cliente desconhecido, quem está num polo conta como contrário. "Parte contrária" segue como termo genérico sem polo. Cliente num processo e no mesmo polo de outro cliente não gera alerta. O aviso vai aos responsáveis do registro (sem responsáveis, aos administradores); o alerta aparece nas fichas do processo e do contato. Processo ou caso que a pessoa não pode ver não aparece, sem nenhuma informação. Na Fase 4, o termo vindo do Comunica CNJ ou do DataJud é ligado à qualificação | Lista editável (D-61) e termos dos tribunais | Decisão do administrador, 30/10/2026 |
| 26 | Núcleo D-62: número CNJ consultado na API pública ao salvar | Por enquanto só a conferência dos dígitos verificadores. Na Fase 4, a consulta segue os dados da API de acesso (DataJud) | Integração é da Fase 4 | Pendente para a Fase 4 (administrador, 30/10/2026) |
| 27 | Núcleo D-58: processo nasce com pasta no OneDrive | Fica para a configuração do OneDrive | Integração é da Fase 4 | Pendente: OneDrive configurado depois (administrador, 30/10/2026) |
| 28 | Especificação 8.1: vínculos de recurso, desdobramento e apenso | Tabela `processo_vinculos` (processo de origem, processo vinculado, tipo, observação). Recurso com número próprio (agravo de instrumento) e desdobramento (incidente, cumprimento de sentença, embargos, processo desmembrado) são processos próprios ligados à origem; o recurso nos próprios autos mantém o número (Resolução CNJ 65/2008) e entra como andamento. Apenso tramita junto do principal e só aparece na lista com "Mostrar apensos", como no Astrea. Cada processo tem uma origem só, sem ciclo. Na ficha: seção "Recursos, desdobramentos e apensos", com "Cadastrar novo" (já com cliente, área, acesso e responsáveis da origem) ou "Vincular um processo já cadastrado". Vínculo com processo que a pessoa não pode ver não aparece | Pedido do administrador; estrutura observada no Astrea (mapa-astrea-complemento) | Administrador, 30/10/2026 |
| 29 | Especificação 8.1: andamentos sincronizados do DataJud, monitoramento | Andamento manual, com data e descrição (fonte "manual"); repetido é recusado. A sincronização e o monitoramento vêm na Fase 4 | Integração é da Fase 4 | Aceita pelo administrador, 30/10/2026 |
| 30 | Especificação 8.1: fases configuráveis e equipe com papéis responsável, advogado e estagiário | Fase e papel são texto livre com essas sugestões (D-65). A configuração das fases fica para Configurações (bloco E) | — | Aceita pelo administrador, 30/10/2026 |
| 31 | Especificação 8.1: financeiro do processo | A aba entra com o Financeiro (bloco D). Prazos, audiências e tarefas aparecem só para consulta até as telas do bloco C | — | Aceita pelo administrador, 30/10/2026 (pendente para C e D) |
| 32 | Núcleo D-67: acesso a processo privado gera registro | Cada abertura da ficha de processo ou caso restrito vai para registros de acesso e auditoria. Lista e busca geral não mostram o que a pessoa não pode ver | — | Aceita pelo administrador, 30/10/2026 |

## Publicações (bloco B4)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 33 | Núcleo D-103 e especificação 8.1: entrada pela API Comunica e pelo DataJud; cadastro de advogados monitorados por OAB e seccional | A tela trabalha com as publicações gravadas. A coleta e o cadastro dos advogados monitorados vêm na Fase 4, junto com a integração (os parâmetros ficam em `integracoes_coleta`). O botão "Atualizar" recarrega a lista | Integração é da Fase 4 | Pendente para a Fase 4 |
| 34 | Núcleo D-105: tratar adiciona prazo, audiência, tarefa, evento e histórico | Prazo, tarefa (lista "Publicações", ligada ao processo), audiência e histórico (o texto entra como andamento do processo, com a fonte da publicação). Evento entra com a Agenda (bloco C). Sem nenhuma ação, é preciso marcar "Li a publicação e ela não pede nenhuma ação" | — | Aceita pelo administrador, 30/10/2026; evento pendente para C |
| 35 | Núcleo D-106: sugestões de tratamento por IA | Fica para a IA de leitura de publicações (fase posterior à 0.1, CLAUDE.md) | Fora da 0.1 | Pendente, fase posterior |
| 36 | D42: publicação sem processo notifica; com o processo já cadastrado, falta só o vínculo | Com processo cadastrado com o mesmo número CNJ, a publicação é vinculada sozinha ao chegar. Processo cadastrado depois (ou com o número corrigido) recolhe as publicações não tratadas que esperavam por ele, e o aviso de publicação sem processo sai dos não lidos. Número em formato diferente fica para o vínculo manual na ficha. As publicações aparecem na linha do tempo do processo (aba "Linha do tempo", junto com os andamentos) | Pedido do administrador | Administrador, 30/10/2026 |
| 37 | Núcleo D-110: filtros por processo ou texto, data de divulgação, responsável, tipo, vinculada, status da intimação eletrônica, estado e status, com chips removíveis | Busca por número ou texto, período de divulgação, responsável do processo, tipo do ato, com ou sem processo, situação (não tratada, tratada, descartada; a lista abre nas não tratadas) e tribunal, com chips removíveis. O status da intimação eletrônica depende dos dados do Comunica (Fase 4) | Dado ainda não recebido | Aceita pelo administrador, 30/10/2026; intimação pendente para a Fase 4 |
| 38 | Núcleo D-109: exportar, imprimir e atualizar com os filtros | Exportação em CSV (abre no Excel), registrada na auditoria; impressão pelo navegador, sem menu e filtros; "Atualizar" recarrega | — | Aceita pelo administrador, 30/10/2026 |
| 39 | Núcleo D-10: o cálculo final do prazo é do advogado | Sem a data final, o sistema calcula: dias corridos, ou dias úteis pulando fins de semana e feriados nacionais e do tribunal cadastrados. A data final pode ser digitada | Feriados estaduais e municipais ainda não entram | Aceita pelo administrador, 30/10/2026 |
| 40 | Núcleo D-66: processo privado não aparece para quem não pode ver | Publicação de processo restrito aparece na lista e na ficha para todos; o processo continua restrito (sem link e sem dados dele). Trata quem vê o processo ou recebe a OAB da publicação | Decisão do administrador | D54, administrador, 30/10/2026 |
| 41 | Especificação 8.1: cadastro de advogados monitorados por OAB e seccional | Configurações › Integrações › OABs monitoradas: advogado do escritório (OAB no cadastro do usuário; se faltar, a informada vai para o cadastro), advogado de fora ou sociedade de advogados (OAB e seccional gravadas na lista), com quem recebe as publicações e a opção de pausar a pesquisa. Na lista de Publicações, filtro "Minhas OABs" ou por OAB. A OAB no cadastro do usuário passa a ser editada também na tela de Usuários (bloco E). A pesquisa nos canais é da Fase 4 | Pedido do administrador | D54, administrador, 30/10/2026 |

## Tarefas (bloco C1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 42 | Especificação 8.1: kanban | Quadro com uma coluna por situação (pendente, em andamento, feita, concluída), até 200 tarefas, com os mesmos filtros da lista. O cartão é arrastado para outra coluna: soltar envia a mesma ação do botão da ficha (iniciar, marcar feita, voltar a pendente, concluir; reabrir pede o motivo) e a página recarrega no quadro. Quem pode cada movimento é conferido no servidor; movimento que não existe mostra um aviso | Pedido do administrador | Administrador, 30/10/2026 |
| 43 | Núcleo D-46: ao concluir, perguntar se cria outra tarefa | Depois de concluir, a ficha pergunta "Criar a próxima tarefa?". A nova vem com o vínculo, a lista, a prioridade e os responsáveis da anterior, e fica ligada a ela (histórico nas duas fichas) | — | Aceita pelo administrador, 30/10/2026 |
| 44 | Núcleo D-42: data obrigatória | Tarefa nova não aceita data no passado; na edição, a data já gravada pode ficar | Tarefa nascida atrasada bloquearia honorários na hora (D20) | Aceita pelo administrador, 30/10/2026 |
| 45 | Núcleo D-66 | Tarefa ligada a processo ou caso restrito aparece só para quem vê o registro ou é responsável por ela (lista, quadro, ficha e busca geral). Só se vincula tarefa a processo ou caso que a pessoa pode ver | — | Aceita pelo administrador, 30/10/2026 |
| 46 | Núcleo D-49: lista é agrupador livre criado pelo usuário | No formulário: escolher a lista ou "Criar lista nova" pelo nome. Lista excluída não volta por aqui; restaurar é do administrador | Regra de restauração | Aceita pelo administrador, 30/10/2026 |
| 47 | D06: cancelada é evento de negócio, não exclusão | "Cancelar" (quem criou, Administrador ou Advogado Principal, com motivo visível) e "Excluir" (só Administrador e Advogado Principal, com motivo, para tarefa criada por engano) ficam separados | — | Aceita pelo administrador, 30/10/2026 |
| 48 | Especificação 8.1, Agenda: "Tarefas sem data" no painel lateral | Toda tarefa tem data (núcleo D-42). Não existe tarefa sem data; o painel sai da Agenda (C3) | Confirmado pelo administrador | Administrador, 30/10/2026 |
| 49 | Núcleo D-54: painel de atrasos conta só tarefas a concluir | Fica para a Área de Trabalho (C5). A lista já tem o filtro "Só atrasadas" | — | Pendente para C5 |

## Prazos e Audiências (bloco C2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 50 | Núcleo D-85a: remarcação só pelo advogado principal ou administrador; qualquer usuário cria a solicitação | Quem decide remarca direto (o pedido e a aprovação ficam registrados juntos, na auditoria). Os demais enviam o pedido, que avisa administradores e advogados principais; eles aprovam ou recusam na aba "Pedidos de remarcação" ou na ficha. O pedido não é editado nem apagado | Evita pedido e aprovação em duas telas para quem decide | Aceita pelo administrador, 30/10/2026 |
| 51 | Núcleo D-84 e D43: estados do prazo | O estado muda na ficha, por quem edita no módulo; não gera versão (só datas e responsável geram, D08) e fica na auditoria. "Perdido" não é automático: prazo aberto com o fim passado aparece como "Atrasado" (e já bloqueia honorários, D20) | O advogado confirma a perda | Aceita pelo administrador, 30/10/2026 |
| 52 | Núcleo D-27 e D-87a: aviso um dia antes | Aviso ao responsável dois dias úteis antes do fim, uma vez por versão, pelo comando diário das 7h | Decisão do administrador | D55, administrador, 30/10/2026 |
| 53 | Núcleo D-86a: resultado com campos próprios | Realizada com anotações opcionais; adiada e cancelada com motivo obrigatório. Redesignar é a remarcação | Decisão do administrador | D55, administrador, 30/10/2026 |
| 54 | Núcleo D-35: audiência recorrente | Até 52 ocorrências, com intervalo em dias; cada uma é uma audiência própria, com situação e resultado, ligadas pela série | — | Aceita pelo administrador, 30/10/2026 |
| 55 | Núcleo D-16: ao criar audiência, sugerir tarefa | Sugestões por tipo e polo do cliente (ex.: conciliação: confirmar presença, proposta de acordo, representante com poderes, contestação se o cliente é réu; instrução: rol e intimação de testemunhas, roteiro, memoriais; una: defesa, preposto, testemunhas, razões finais; julgamento: sustentação, recurso; oitiva), com os artigos do CPC e da CLT. O usuário marca, ajusta a data e cria; ficam na lista "Audiências" | Pedido do administrador | D55, administrador, 30/10/2026 (lista a revisar por advogado) |
| 56 | Núcleo D-85a | Data, local, link e modalidade da audiência só mudam pela remarcação; responsáveis, órgão e observações são editados na ficha. Audiência nova precisa ser no futuro | — | Aceita pelo administrador, 30/10/2026 |
| 57 | Núcleo D-34, D-37, D-39, D-40, D-41: lembrete automático ao cliente, status de envio e erro sem canal | Dependem do envio por WhatsApp e e-mail (Fase 4) | Integração é da Fase 4 | Pendente para a Fase 4 |
| 58 | Núcleo D-11: audiência listada em Audiências e na Agenda | Lista em Prazos e Audiências e na Agenda | — | Feito no C3 |

## Agenda (bloco C3)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 59 | Núcleo D-23a ("a Agenda mostra apenas Eventos e Audiências") e especificação 5 ("todas as tarefas, eventos, audiências e prazos") | Eventos, audiências, prazos abertos e tarefas a concluir, cada um com uma cor, com filtro de tipo. Atendimento fora. A audiência redesignada não aparece (só a nova) | Decisão do administrador | D56, administrador, 31/10/2026 |
| 60 | Modelo de dados: não tem a tabela de eventos | Tabelas `eventos` e `evento_usuario` | Decisão do administrador | D56, administrador, 31/10/2026 |
| 61 | Especificação 8.1: filtros da Agenda, inclusive etiquetas | Período, tipo, "De quem" (os meus, equipe ou pessoa), etiqueta e busca. Etiquetas criadas em eventos, tarefas e processos | Decisão do administrador | D57, administrador, 31/10/2026 |
| 62 | Especificação 8.1: painel lateral com Atividades do escritório e Tarefas sem data | Tarefas sem data não existem (D-42). As atividades (timesheet) vêm com o C4 e a Área de Trabalho (C5) | — | Pendente para C4 e C5 (administrador aguarda) |
| 63 | Especificação 8.1: alertas escalonados D-15, D-7, D-3, D-1, "Vence hoje" e "Atrasado" | No prazo: "Faltam 15, 7 ou 3 dias", "Falta 1 dia", "Vence hoje" e "Atrasado". Na tarefa: "Vence hoje" e "Atrasada". Na lista de hoje, prazos e tarefas atrasados ficam no topo | — | Aceita pelo administrador, 31/10/2026 |
| 64 | Especificação 8.1 e D-25: sincronização com o Google Calendar | Botão "Adicionar ao Google Agenda" em evento, audiência e prazo, e assinatura automática por usuário (endereço secreto iCalendar), ligada só em produção. O link automático do Meet e a gravação na agenda do Google pela API vêm na Fase 4 | Decisão do administrador | D57, administrador, 31/10/2026 |
| 65 | Evento: situação | Agendado, realizado e cancelado; o cancelado aparece riscado na Agenda. Excluir é só para evento lançado por engano | — | Aceita pelo administrador, 31/10/2026 |
| 66 | Especificação 8.1: exibições em lista, dia, semana e mês | Também Ano (doze meses com os dias que têm compromisso). A Lista tem início e fim escolhidos, até um ano. A lista de Tarefas ganhou o mesmo período | Pedido do administrador | D57, administrador, 31/10/2026 |

## OneDrive e Arquivos (antecipado da Fase 4)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 67 | Ordem das fases | OneDrive e Arquivos entraram antes do fim da Fase 3 | Pedido do administrador | D58, aprovado |
| 68 | "Dados de produção não vão para o dev" | O dev usa as pastas reais do OneDrive; grava até a produção entrar no ar, depois só lê | Validação com a estrutura real | D58, aprovado |
| 69 | Especificação 8.3: uma pasta por área | Áreas podem dividir pasta e prefixo (CR - CRIMINAL; as demais em N - NOVOS); número parte do maior existente ou do definido (N313, CR036) | Estrutura atual do escritório | D58, aprovado |
| 70 | Especificação 8.1: edição via Office Online | Explorador com árvore, arrastar e soltar, pré-visualização no Holocron, editar online e no computador; sem "abrir no OneDrive" e sem "Mover" | Pedido do administrador | D60, aprovado |
| 71 | Especificação 8.6: clientes externos não acessam pastas | Compartilhar por link (leitura ou escrita, qualquer pessoa ou só do escritório) ou convite por e-mail, só Administrador e Advogado Principal | Pedido do administrador | D59, aprovado |
| 72 | Especificação 8.6: permissões de pastas | Automático pela associação ao processo (pasta do cliente) e pastas liberadas no cadastro do usuário; processo restrito continua escondido | Pedido do administrador | D60, aprovado |
| 73 | Vincular pastas antigas (Astrea) | Só a tela de conferência; o vínculo fica para a importação do sistema antigo | Pedido do administrador | A importar |

## Timesheet e Área de Trabalho (C4, C5)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 74 | Menu (seção 5) não tem Timesheet | Timesheet abre pelo ícone do cronômetro na topbar (/timesheet), com lançamento manual, cronômetro e período; a tarefa ganhou "Iniciar cronômetro" | O módulo existe (7.1, 7.5), mas não tem item de menu | Aprovado em 31/10/2026 |
| 75 | Especificação 7.5: cada um lança só as próprias horas | Todos veem as horas de qualquer usuário (regime aberto); só o dono lança e exclui | Timesheet está nos módulos abertos (7.1) | Aprovado em 31/10/2026 |
| 76 | Área de Trabalho: KPIs e widgets | Indicadores (vence hoje, 7 dias, atrasados, publicações a tratar, notificações novas), próximos 7 dias, atrasados, movimentações e notificações, sempre do próprio usuário | Versão simples; a estética entra na revisão visual | Aprovado em 31/10/2026 |

## Financeiro (bloco D)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 77 | Especificação 8.1: caixas múltiplas, transferências, centros de custo | Livro Caixa único (saldo anterior, entradas, saídas e saldo do mês); categoria livre no lançamento | Não há tabela de caixas na revisão 1.1; entra com o Mercado Pago (Fase 4) ou em decisão nova | Aprovado em 31/10/2026 |
| 78 | Parcelamento (núcleo D-119) | Valor total dividido em parcelas iguais em centavos; a diferença fica na última; uma por mês a partir do vencimento | Regra simples para a tela | Aprovado em 31/10/2026 |
| 79 | Especificação 8.4: regras de pagamento por área (adiantamento do dia 10, mínimo da Gláucia) | Regras de rateio por percentual cadastráveis; adiantamento e mínimo mensal ainda não automáticos | Pedem regra de calendário própria; ficam para decisão | Aprovado em 31/10/2026 |
| 80 | Extrato em PDF/Excel no OneDrive | Não feito nesta fase; os relatórios exportam CSV | Fase 4 (arquivamento automático) | Aprovado em 31/10/2026 |

## Configurações (bloco E)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 81 | Especificação 8.6: cadastro de usuário igual ao de clientes (3 abas) | Cadastro simples (nome, e-mail, perfil, OAB, ativo) e link de senha por e-mail; pastas em Arquivos à parte | Os dados pessoais do usuário ficam para a revisão de cadastro | Aprovado em 31/10/2026 |
| 82 | Matriz de permissões (D35) | Tela com perfil × módulo × ação; o administrador nunca perde Configurações | Evitar trancar o sistema | Aprovado em 31/10/2026 |
| 83 | Fluxos de tarefas | Tela cria fluxo com uma ação (criar tarefa ou notificar), lista, desliga e religa; fluxos com várias ações e condições continuam pelo serviço | Versão simples | Aprovado em 31/10/2026 |
| 84 | WhatsApp Business e Aparência | Telas informativas; cadastros e troca de logo/cores entram na Fase 4 e na revisão visual | Dependem da integração e do design | Aprovado em 31/10/2026 |

## Relatórios (bloco F)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 85 | Exportação CSV/Excel/PDF | Os 10 relatórios por período, na tela e em CSV (abre no Excel) | PDF e Excel nativo ficam para depois | Aprovado em 31/10/2026 |
| 86 | Relatório de Impostos | Base para a apuração: receitas recebidas por mês e despesas por categoria | Não há regra fiscal definida | Aprovado em 31/10/2026 |

## Documentos e Mensagens (bloco G)
| # | Documento | O que foi feito | Por quê | Situação |
|---|---|---|---|---|
| 87 | Contratos e Procurações como cadastro | Listas que buscam no OneDrive os arquivos com "contrato" ou "procuração" no nome, nas pastas que o usuário vê | Sem cadastro duplicado (D02); a geração por modelo vem com o Criador de Peças | Aprovado em 31/10/2026 |
| 88 | Modelos: pasta configurável | Pasta fixa DOCUMENTOS › MODELOS da raiz, só administradores | Simples; pode virar configuração | Aprovado em 31/10/2026 |
| 89 | Criador de Peças, Jurisprudência, IA | Telas de "fase posterior" | Fora da 0.1 (seção 9) | Aprovado em 31/10/2026 |
| 90 | Mensagens internas | Conversas (recebidas, enviadas; administrador vê todas, com auditoria), resposta a todos, aviso ao destinatário, vínculo a processo e sugestão por CNJ com confirmação. Webmail na Fase 4 | D26 a D28 | Aprovado em 31/10/2026 |
| 91 | Agenda no Google | Assinatura ligada também no dev | Pedido do administrador | D57 revista, aprovado |

## Várias pastas e importação do Astrea
| # | Documento | Feito | Motivo | Situação |
|---|---|---|---|---|
| 92 | Especificação 8.3: uma pasta por cliente | Pasta atual + anteriores por contato ou processo; associar, tornar atual e desassociar | Clientes migraram de pasta (D61) | Aprovado em 31/10/2026 |
| 93 | Pasta de modelos fixa (item 88) | Escolhida em Configurações › OneDrive | Pedido do administrador (D61) | Aprovado em 31/10/2026 |
| 94 | Área do processo (obrigatória) | O Astrea não tem área: deduzida pela pasta (CR = Criminal; E, ER, EC = Eleitoral), pela justiça do CNJ (5 = Trabalhista, 6 = Eleitoral) e pelas etiquetas; sem pista, Cível | Ajuste depois na ficha | Aprovado em 31/10/2026 |
| 95 | CNJ único (D09) | 52 registros do Astrea repetem o número de outro: viram um processo só (partes, tarefas e históricos juntos) | O Holocron não aceita número repetido | Aprovado em 31/10/2026 |
| 96 | Processo judicial exige CNJ válido | Número fora do padrão (23) entra como extrajudicial, com o número original no objeto | Evitar perder o registro | Aprovado em 31/10/2026 |
| 97 | Históricos | 105 mil andamentos ligados aos processos. 110 mil vêm do Astrea sem o processo (110.109 andamentos e 369 eventos) e não têm como ser ligados | Limite do export; o DataJud (Fase 4) traz os andamentos pelo número | Aprovado em 31/10/2026 |
| 98 | Publicações | Recebidas há mais de 30 dias antes do backup entram como tratadas; as recentes, a tratar | Evitar 4 mil pendências antigas | Aprovado em 31/10/2026 |
| 99 | Auditoria | Cada registro importado é auditado, menos os andamentos (em lote, com um registro de resumo) | Volume | Aprovado em 31/10/2026 |
| 100 | Não importados | Financeiro (decisão), anexos de documentos (41, ficam no Astrea), comentários avulsos (25) e a marcação "Importante" | Sem equivalente direto | Aprovado em 31/10/2026 |
| 101 | Usuários do Astrea | Ligados pelo e-mail de login ou pelo nome completo (do contato ligado ao usuário no Astrea); quem não existir fica sem responsável (ou com o usuário padrão do comando) | Os usuários são cadastrados antes, em produção | Aprovado em 31/10/2026 |
| 102 | Etiquetas com cor | Cada etiqueta tem uma cor (a do Astrea na importação; escolhida em Configurações › Sistema › Etiquetas) e aparece preenchida nessa cor, como no Astrea | Pedido do administrador | Aprovado em 31/10/2026 |
| 103 | Texto das tarefas do Astrea | A primeira linha da descrição vira o título da tarefa; o resto, com as quebras de linha, vai para os detalhes | Pedido do administrador | Aprovado em 31/10/2026 |
| 104 | Senha no cadastro do usuário | O administrador pode definir a senha ao criar o usuário (regra D29). Em branco, segue o link por e-mail. Na primeira entrada o usuário cadastra o 2FA; depois troca a senha em Segurança da conta (senha atual e código, D34) | Pedido do administrador | Aprovado em 31/10/2026 |
| 105 | Usuários do Astrea criados por comando | `astrea:usuarios`: cria os usuários do backup com uma senha padrão digitada na hora, antes da importação (para manter os responsáveis). Perfil: administrador do Astrea → Administrador; Coordenador → Advogado Principal; demais → Advogado; inativo entra desativado. 2FA no primeiro acesso | Pedido do administrador | Aprovado em 31/10/2026 |
| 106 | Menções nos comentários das tarefas | "@" lista os usuários; o mencionado (que vê a tarefa) recebe um aviso com link para o comentário. Na importação, "@[Nome](código)" do Astrea vira "@Nome", sem aviso; a hora dos comentários (UTC no Astrea) é convertida para Brasília | Pedido do administrador, como no Astrea | Aprovado em 31/10/2026 |
| 107 | Índice alfabético em Contatos e Clientes | Barra com as letras A a Z e "#" (número ou símbolo), pela primeira letra do nome sem acento, mantendo os outros filtros | Pedido do administrador, como no Astrea | Aprovado em 31/10/2026 |
