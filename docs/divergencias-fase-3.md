# Divergências da Fase 3

Diferenças entre o que foi implementado nas páginas do menu e os documentos de referência. Nada foi corrigido em silêncio: cada item tem a origem e quem decidiu. Itens "Implementação" são escolhas técnicas que aguardam o aceite do administrador. Blocos A, B1, B2 e B3 revisados e aceitos em 30/10/2026.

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
| 10 | Núcleo D-77: o agendamento é um Evento na Agenda, vinculado ao atendimento | Fica para a Agenda (C3), onde os eventos são criados | — | Pendente para C3 |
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
