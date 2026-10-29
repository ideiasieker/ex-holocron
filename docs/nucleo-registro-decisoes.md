# Holocron — Registro de Decisões do Núcleo de Dados

Oct 28, 2026 · @Tomás

## Rodada 1: arquitetura e cadastros

- **D-01** Arquitetura exclusiva desta instalação (Djuric Advocacia), não multi-tenant. Instalador no primeiro acesso cria administrador, perfis e dados iniciais.
- **D-02** Contato é o cadastro-base de qualquer pessoa ou empresa. Nunca duplicado.
- **D-03** Cliente é um papel sobre Contato. Todo Cliente é um Contato; nem todo Contato é Cliente.
- **D-04** Um Contato pode ser cliente em um processo e parte contrária em outro. O papel pertence ao vínculo com o processo.
- **D-05** Caso é a unidade de trabalho jurídico: fase inicial de processo ou movimentação extrajudicial sem número CNJ.
- **D-06** Um caso gera no máximo um processo. Não há agrupador acima do caso.
- **D-07** Processo extrajudicial tem a mesma estrutura do judicial, sem número CNJ e sem consulta à API pública.
- **D-08** Atendimento sempre nasce de um Contato. Não existe caso ou processo sem Contato.
- **D-09** Uma publicação gera exatamente um prazo.
- **D-10** Prazo pode ser sugerido por IA ou cadastrado manualmente. O cálculo final é do advogado responsável.
- **D-11** Audiência é um Evento do tipo Audiência, listado em Audiências e na Agenda.
- **D-12** Documento se vincula a cliente e a processo. Clientes antigos sem pasta são vinculados manualmente pelo administrador.
- **D-13** Tarefa está sempre ligada a um andamento de caso ou processo.
- **D-14** Atividade é o registro de tempo (timesheet) dedicado a uma tarefa.

## Rodada 2: conversão, audiências virtuais, notificações e menu

- **D-15** Caso protocolado vira processo com número CNJ. O registro de caso deixa de existir como caso.
- **D-16** Ao criar audiência, o sistema sugere criar tarefa. Não é obrigatório.
- **D-17** Contato que aparece como cliente e parte contrária gera alerta de conflito de interesse, apenas para registro. Não bloqueia.
- **D-18** Pasta mínima por cliente. Havendo processos, subpastas por processo (CR001, CR001.1, CR001.2).
- **D-19** Atendimentos e audiências podem ser virtuais, via Google Meet com conta paga do escritório.
- **D-20** Qualquer usuário pode gerar o link do Meet pela conta configurada.
- **D-21** Reuniões gravadas, preferencialmente de forma automática, com áudio e vídeo.
- **D-24** Ao converter caso em processo, o histórico (andamentos, tarefas, documentos, atendimentos) permanece vinculado.
- **D-25** Link do Meet criado no agendamento e também sob demanda, no botão Iniciar.
- **D-26** Legendas são requisito. Origem (automática do Meet ou transcrição própria) depende de validação técnica.
- **D-27** Notificações: andamento processual e prazo encerrando, com aviso um dia antes. Audiências não geram notificação por esta regra.
- **D-28** Impostos registra o valor total retido ou pago por honorário, sem discriminar tipo de imposto.
- **D-29** Indicação é atributo de origem do Cliente: identifica o Contato que o indicou.
- **D-30** Relatórios são consultas sobre os dados, não entidades próprias.
- **D-31** Notificação de andamento vai para Advogado Principal, Advogado e Estagiário vinculados ao processo, e para quem marcou o processo como importante. Marcação de importância é individual.

## Rodada 3 e 4: mensagens, alias e visibilidade

- **D-32** Cada usuário visualiza e responde apenas o e-mail cadastrado para ele, mesmo que seja alias. Sem visibilidade cruzada entre usuários.
- **D-32a** Caixas físicas compartilhadas continuam na infraestrutura. A regra D-32 é de visibilidade no sistema, não de caixa no servidor.
- **D-27** complementada: prazo encerrando gera aviso um dia antes, para o responsável e os vinculados ao processo.

## Pendências e perguntas em aberto

**Validação técnica**

- [ ] D-22: gravação automática e legendas do Google Meet (plano Workspace e API)
- [ ] D-23: confirmar menu (Atendimento ; identidade de envio por alias em Mensagens; Google em Atendimento e Agenda)

**Perguntas**

- P-12 foi respondida; sem pendência
- Conflito de interesse (D-17) deve listar processos ou só marcar o Contato?

## Próximo passo: modelo de entidades

A partir de D-01 a D-32, o primeiro modelo cobre cinco núcleos:

- **Pessoas:** contatos, clientes (papel sobre contato), vínculos contato-processo
- **Jurídico:** casos, processos, movimentações, publicações, prazos, audiências, atendimentos
- **Operacional:** tarefas, atividades de tempo, eventos de agenda, notificações
- **Financeiro:** honorários, impostos por honorário, lançamentos, regras de rateio, rateio aplicado
- **Documentos e e-mail:** documentos, pastas, caixas, aliases, vículo caixa-usuário; auditoria e registros de acesso

Fica em aberto: o menu (D-23) e a validação do Meet (D-22). Ja respondidos.
