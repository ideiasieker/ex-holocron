# Holocron — Decisões do Núcleo de Dados (rodada 2)

Oct 28, 2026 · @Tomás

## Evento e audiência

- **D-33** Evento pode existir sem vínculo a processo, caso ou atendimento.
- **D-34** Notificação ao cliente é automática no horário do alerta, com pedido de confirmação de leitura registrado na auditoria.
- **D-35** Audiência pode ser recorrente. Cada ocorrência é uma audiência própria, com status individual.
- **D-37** Status de envio: enviado, entregue e aberto (e-mail) ou lido (WhatsApp, se o aparelho confirmar). Nunca se promete leitura em e-mail.
- **D-38** Envio automático é a regra padrão. Modelos de mensagem são cadastráveis em fase posterior.
- **D-39** Cada ocorrência recorrente gera notificação própria. Alteração de data ou hora exige confirmação do usuário antes de novo aviso.
- **D-40** Todo cliente com audiência recebe lembrete automático um dia antes, separado do alerta interno.
- **D-41** Lembrete sem canal válido (sem e-mail e sem WhatsApp) gera erro visível em popup ao responsável e na tela de Notificações.

## Tarefa

- **D-42** Campos: descrição (obrigatória), data sem hora (obrigatória), lista de tarefas (obrigatória), vínculo (processo, caso, atendimento ou nenhum), responsáveis (um ou vários), prioridade (obrigatória).
- **D-43** Tarefa avulsa, sem vínculo, é permitida. D-13 vale só quando houver vínculo.
- **D-44** Dupla checagem em três estados: pendente → feita (marcada pelo responsável) → concluída (somente administrador ou advogado principal).
- **D-45** Tarefa concluída é irreversível e visível a todos os usuários com acesso ao módulo. Não pode ser reaberta.
- **D-46** Ao concluir, o sistema pergunta se deve criar outra tarefa para o mesmo caso ou processo, formando o histórico. Vale também para tarefa avulsa (D-50).
- **D-47** Prioridade é obrigatória: baixa, média, alta, urgente (D-48).
- **D-49** Lista de tarefas é agrupador livre criado pelo usuário.
- **D-51** Todos os usuários filtram por: a concluir, concluídas, canceladas e todas.
- **D-52** Cancelamento por criador, administrador ou advogado principal, com motivo obrigatório visível a quem vê a tarefa.
- **D-53** Ao marcar como feita, a conferência notifica todos os administradores e advogados principais. A primeira conclusão encerra a conferência para os demais, com registro de quem concluiu.
- **D-54** Painel de atrasos da Área de Trabalho conta apenas tarefas a concluir.

## Processo

- **D-55** Processo judicial exige número CNJ válido. Extrajudicial não exige.
- **D-56** Clientes e outros envolvidos são Contatos, com qualificação no vínculo com o processo.
- **D-57** Três níveis de acesso: público, privado (só os vinculados) e por equipe. Escolhido por processo.
- **D-58** Processo nasce com pasta OneDrive e subpasta própria (D-18).
- **D-59** Nível de acesso é exceção explícita ao regime aberto dos módulos.
- **D-60** Tipo de ação é texto livre, com sugestões das entradas já usadas.
- **D-61** Qualificação de envolvido é lista editável pelo administrador.
- **D-62** Número CNJ é validado pela máscara e consultado na API pública ao salvar. Vale só para judicial.
- **D-63** Processo pode ter vários responsáveis.
- **D-64** Equipes são cadastradas em Configurações e reutilizadas nos processos.
- **D-65** Papel do responsável não é lista fixa. A tela exibe todos os usuários.
- **D-66** Processo privado é visível só a administrador, advogado principal e responsáveis vinculados. Demais usuários não veem nem na lista, nem na busca, nem nas notificações.
- **D-67** Todo acesso ao conteúdo de processo privado (documentos, andamentos, partes, financeiro vinculado) gera registro na auditoria com usuário, data e hora.

## Caso

- **D-68** Caso sempre tem pelo menos um Contato. Pode ser aberto sem atendimento de origem.
- **D-69** Caso aberto direto é permitido. O campo Origem registra direto ou o atendimento de origem.
- **D-70** Acesso do caso passa ao processo na conversão, sem alteração pelo usuário.
- **D-71** Caso não cria pasta própria. Usa a pasta do cliente até virar processo (D-18).
- **D-72** Clientes e outros envolvidos do caso são Contatos da lista geral, com qualificação no vínculo. São copiados na conversão.
- **D-73** Outros envolvidos podem vir da consulta pública do processo, marcados como tal, além da entrada manual.
- **D-74** Descrição é obrigatória, copiada para o objeto do processo na conversão. Serve de base para poderes de procuração e contrato.
- **D-75** Status fixo: aberto, em andamento, concluído, arquivado. Sem prazo de encerramento.
- **D-76** Caso concluído ou arquivado continua visível a todos e aparece na lista padrão.

## Pendências e próximo formulário

**Pendências técnicas e de decisão**

- [ ] D-22: gravação automática e legendas do Google Meet (plano Workspace e API)
- [ ] D-23: confirmar menu (Atendimento com agenda virtual; Casos com filtro Convertidos; identidade de envio por alias em Mensagens; Google em Atendimento e Agenda)
- [ ] D-17: alerta de conflito só marca o Contato, ou também lista os processos?

**Próximo formulário:** Atendimento, a partir de D-77.

## Rodada 3: Atendimento, Menu, Contatos

**Atendimento**

- **D-77** Atendimento é o registro do que foi conversado. O agendamento é um Evento na Agenda, vinculado ao atendimento.
- **D-78** Atendimento pode ter vários Contatos, com um marcado como principal para comunicações.
- **D-79** Modalidade padrão presencial. Se virtual, o sistema anexa o vídeo do Google Meet do dia.
- **D-80** Sem gravação automática, o administrador é notificado 48 horas depois, só em dias úteis, para anexar manualmente.
- **D-81** Tarefa é sugerida ao salvar o atendimento, não obrigatória.
- **D-82** Resultado é opcional: lista (caso aberto, orientação dada, encaminhado, sem interesse, outro) e texto livre.
- **D-83** Proposta financeira e documentos necessários ficam no atendimento. Podem ser enviados ao cliente como proposta completa ou por campo, por WhatsApp ou e-mail, com registro de envio.
- **D-84** Registros adicionais são permitidos, com data e autor.
- **D-85** Notificação de gravação pendente vai só para o administrador.
- **D-86** Proposta é versionada. O sistema guarda a versão enviada e a aceita.
- **D-87** Aceite da proposta cria o caso automaticamente, com tarefa Inicial de 15 dias corridos para o responsável.
- **D-88** Tarefa Inicial conta 15 dias corridos e tem o mesmo responsável do atendimento.
- **D-89** Com mais de um responsável, a tarefa Inicial é única, vinculada a todos.

**Menu (D-23 fechado)**

- **D-23a** Atendimento não aparece na Agenda. A Agenda mostra apenas Eventos e Audiências. Ajusta D-77.
- **D-23b** Casos têm filtro Convertidos, sem duplicar registro.
- **D-23c** Mensagens: remetente é sempre um e-mail cadastrado para o próprio usuário (D-32).
- **D-23d** Botão de link do Meet em Atendimento e Agenda, para qualquer usuário.
- **D-62** Notificações aparecem na Área de Trabalho e na topbar, com contador.
- **D-63b** Fluxos de tarefas são modelos que definem tarefas e ações automáticas. Podem ser disparados por evento de outro módulo (ex.: aceite de proposta). Só o administrador desliga um fluxo automático.
- **D-64b** Inteligência Artificial: em Documentos, uso das skills; em Configurações, gestão de skills, prompts, programações e regras de API.
- **D-66a** Todos os usuários usam as skills. O administrador pode restringir por área ou perfil.

**Contatos**

- **D-90** Contato tem dois tipos: Pessoa Física e Pessoa Jurídica. Parte processual é qualificação no vínculo com caso ou processo, não tipo de Contato.
- **D-91** CPF ou CNPJ é chave de unicidade. Não é obrigatório, mas sem duplicidade.
- **D-92** Contato sem CPF ou CNPJ gera notificação aos administradores para completar. Permanece até o preenchimento.
- **D-93** Todo cadastro começa como Contato. Ao ser vinculado a caso ou processo, vira Cliente automaticamente.
- **D-94** Perfil tem dois valores: Contato e Cliente.
- **D-95** Tratamento é lista fixa.
- **D-96** Código do Contato é o código da pasta do cliente no OneDrive, quando houver.
- **D-97** Atividade econômica é texto livre.
- **D-98** Contato falecido continua aparecendo nos registros vinculados. Exige novo responsável pelo espólio, e o bloco de óbito é preenchido.
- **D-99** Pessoa de contato da Pessoa Jurídica é marcada, sem tipo de relação. O cadastro pode chegar como Cliente.
- **D-100** Responsável pelo espólio pode ser cadastrado no próprio cadastro do falecido, como novo Contato.
- **D-101** Preencher data de óbito notifica responsáveis dos processos e tarefas vinculados.

**Pendências**

- [ ] D-17: alerta de conflito só marca o Contato, ou também lista os processos?
- [ ] D-22: validação técnica da gravação automática e legendas do Meet

**Próximo formulário:** Publicações.

## Rodada 4: D-17, D-22 e Publicações

- **D-17a** Alerta de conflito de interesse lista os processos envolvidos, para análise do responsável. Não bloqueia.
- **D-22** Viabilidade da gravação automática e das legendas do Google Meet pendente. Validar plano e API da Google Workspace antes de qualquer promessa.
- **D-102** Publicação guarda o texto e as informações estruturadas recebidas. Não guarda PDF.
- **D-103** Entrada por consulta à API Comunica e ao DataJud. API paga fica para fase posterior.
- **D-104** Estados: não tratada, tratada, descartada.
- **D-105** Tratar permite vincular processo e adicionar prazo, audiência, tarefa, evento e histórico. Todos opcionais, com ao menos uma ação ou confirmação explícita.
- **D-105a** Tratar publicação exige vículo com processo. Sem processo, fica não tratada até o cadastro.
- **D-106** Sugestões de tratamento por IA: usuário confirma, edita ou descarta cada uma.
- **D-107** Publicação sem processo cadastrado notifica o advogado pelo nome pesquisado e o administrador.
- **D-108** Descarte não exige motivo e não pode ser desfeito.
- **D-109** Publicações podem ser exportadas, impressas e atualizadas na própria tela, com os filtros aplicados.
- **D-110** Filtros: processo ou texto, data de divulgação, responsável, tipo, vinculada a processo, status da intimação eletrônica, estado e status. Chips removíveis.
- **D-111** Indicadores no topo: não tratadas de hoje, tratadas hoje, descartadas hoje, total não tratadas.

**Próximo formulário:** Prazos e Audiências.

## Rodada 5: Prazos e Audiências, D-22

- **D-84** Estados do prazo: aberto, cumprido, perdido, suspenso e cancelado, com possibilidade de acrescentar estados.
- **D-85a** Remarcação de prazo ou audiência é feita só pelo advogado principal ou administrador. Qualquer usuário pode criar a solicitação, mas não alterar ou apagar.
- **D-86a** Audiência tem resultado: realizada, adiada ou redesignada, com campos próprios.
- **D-87a** Prazo não tem lembrete adicional ao aviso de um dia antes (D-27).
- **D-22 (parcial)** Confirmado: gravação nativa do Meet exige plano Workspace com gravação habilitada (Business Standard, Business Plus, Essentials ou Enterprise), ativada pelo administrador, iniciada pelo host ou co-host. Legendas podem ser gravadas junto ao vídeo, com atraso. Não confirmado: início automático da gravação para todas as reuniões, e leitura das gravações pela API, que pode exigir revisão de segurança do Google. Pendente: plano e configuração da conta Workspace do escritório.

**Próximo formulário:** Financeiro, continuação (regras de rateio e permissões).

## Rodada 6: Financeiro

- **D-112** Livro Caixa é a visão consolidada de todos os lançamentos: automáticos de caso, processo ou cliente, contas, impostos, compras e movimentações.
- **D-113** Lançamento é visível a Atendimento, Financeiro e Administrador.
- **D-114** Lançamento pode criar nova cobrança ou registrar cobrança e informar pagamento feito pelo cliente. O pagamento informado gera notificação ao administrador, que aprova e dá baixa.
- **D-115** Qualquer lançamento financeiro feito por usuário não administrador notifica o administrador.
- **D-116** Honorário pode ser cobrado de três formas, com mais de um por cliente, por processo ou por caso.
- **D-117** Valor e forma de pagamento são exibidos no atendimento para apresentação de proposta e reaproveitados na cobrança. O administrador pode alterá-los.
- **D-118** Administrador pode criar lançamento avulso sem processo, vinculado ao cliente ou a serviço recorrente.
- **D-119** Honorário pode ter condição própria de pagamento: à vista, parcelado ou mensal. Parcelas geram lançamentos mensais. Exemplo: 1x de R$ 5.000 + 5x de R$ 1.000, total R$ 10.000.

**Próximo formulário:** Financeiro, continuação (regras de rateio e permissões).
