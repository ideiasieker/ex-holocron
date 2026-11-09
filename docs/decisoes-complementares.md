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

## D33 — Dispensa e reinício do 2FA pelo administrador
Decidida pelo administrador em 30/10/2026. Complementa a regra geral de 2FA obrigatório. O número D32 foi pulado porque já é citado no núcleo de dados.
- O 2FA continua obrigatório por padrão para todos os usuários.
- O administrador pode dispensar o 2FA de um usuário específico e voltar a exigir depois.
- O administrador pode zerar o 2FA de quem perdeu o celular: o autenticador e os códigos de recuperação são apagados, as sessões abertas são encerradas e, no próximo acesso, o usuário cadastra um novo autenticador.
- Dispensar e zerar exigem motivo. As três ações são registradas na auditoria.
- O administrador não altera o próprio 2FA. Precisa pedir a outro administrador.

## D34 — Recuperação de senha
Decidida pelo administrador em 30/10/2026. Substitui a regra da especificação funcional ("recuperação de senha exige código do autenticador").
- A recuperação de senha é feita só pelo link enviado por e-mail, sem código do autenticador.
- Depois de trocar a senha, a entrada continua exigindo o 2FA.
- A alteração de senha pelo próprio usuário, já dentro do sistema, continua exigindo a senha atual e o código do autenticador.

## D35 — Matriz inicial de permissões
Decidida pelo administrador em 30/10/2026. Completa o contexto v0.2, seção 7.1, que não dizia quem entra em cada módulo restrito.
- **Módulos abertos** (Agenda, Contatos, Tarefas, Contratos, Procurações, Modelos, Atendimento, Casos, Clientes, Processos, Publicações, Prazos e Audiências, Busca Processual, Timesheet): todos os papéis entram, veem, criam e editam. Excluir: só Administrador e Advogado Principal.
- **Financeiro:** Administrador, Advogado Principal, Financeiro e Atendimento (revisto em 30/10/2026, alinhado à D-113 do núcleo, que inclui Atendimento).
- **Relatórios:** Administrador, Advogado Principal e Financeiro.
- **Documentos:** todos os papéis, vendo só as pastas dos processos em que estão na equipe, mais as liberadas pelo administrador. Ninguém exclui arquivos pelo sistema.
- **Configurações e Backup:** só Administrador.
- **Auditoria:** só Administrador, apenas leitura.
- Regras que já estavam nos documentos continuam valendo: regras de rateio visíveis só a Administrador e Advogado Principal; cada beneficiário vê só a própria linha do rateio; concluir tarefa e aprovar mudança de prazo são de Administrador e Advogado Principal.
- A matriz fica no banco (`permissoes_perfil`). Estes são os valores iniciais; o administrador poderá mudar pela tela Configurações > Permissões (Fase 3), com auditoria.

## D36 — Sem preto na interface
Decidida pelo administrador em 30/10/2026. Substitui a regra da especificação funcional (seção 4.2) e do contexto v0.2 (seção 4): "sidebar preta sólida, #000000, fixa, nunca varia".
- O preto deixa de ser cor de fundo. Continua só em textos (títulos e números grandes, token `titulo`).
- A sidebar fica fixa, na cor areia (`#E5E5DF`). O conteúdo segue em areia clara (`#F2F2EE`), e os cards em branco.
- A tela de entrada usa o mesmo areia de fundo.
- A logo recebida, de texto escuro, fica legível nesse fundo. A estética geral ainda será revista com o administrador no navegador.

## D37 — Contato como cadastro único
Decidida pelo administrador em 30/10/2026. Segue as decisões do núcleo (D-02, D-03, D-56, D-90, D-93) no lugar do modelo de dados 1.0 e da tarefa E1, que previam tabelas separadas de clientes e partes.
- Toda pessoa ou empresa é um registro em `contatos` (Pessoa Física ou Jurídica), sem duplicidade. CPF ou CNPJ é único quando informado.
- Cliente não é tabela: é o perfil do contato, que passa a Cliente ao ser vinculado como cliente a um caso ou processo.
- Parte contrária, testemunha, perito e outras são qualificações no vínculo com o caso ou processo, numa lista editável pelo administrador (D-61).

## D38 — Listas auxiliares editáveis em Configurações
Decidida pelo administrador em 30/10/2026. Complementa a D-95 do núcleo ("tratamento é lista fixa").
- Os tratamentos do contato (Sr., Sra., Dr. etc.) são cadastrados pelo administrador numa tela de Configurações, e não fixos no código.
- O mesmo vale para as qualificações do vínculo com caso ou processo (D-61).
- As telas entram na Fase 3. O banco já está pronto (`tratamentos` e `qualificacoes`).
- Confirmado também: o contato vira Cliente só quando é vinculado **como cliente** a um caso ou processo (D-93).

## D39 — Três caminhos a partir do contato
Decidida pelo administrador em 30/10/2026. O dado principal é o cadastro do contato (cliente). A partir dele:
1. **Atendimento → Caso**, e o caso continua como caso ou vira processo.
2. **Caso direto**, sem atendimento, que pode virar processo.
3. **Processo direto**, sem caso.
- O caso guarda o atendimento de origem (vazio quando aberto direto, D-69) e o processo gerado.
- Na conversão em processo: contatos com a qualificação e responsáveis são copiados; a descrição do caso vira o objeto do processo; regra de rateio, nível de acesso e equipe passam ao processo (núcleo D-06, D-15, D-24, D-70, D-72, D-74; D17). A conversão vai para o histórico do caso (D40).
- No caso aberto a partir de um atendimento, só o contato principal entra, como Cliente. Os demais participantes são vinculados manualmente, se necessário.
- Processo judicial exige número CNJ válido e único; o extrajudicial não tem CNJ (núcleo D-07, D-55).
- Um caso gera no máximo um processo.
- As tabelas de atendimento entram já na Fase 2, junto com casos e processos.

## D40 — Situação do caso e histórico da conversão
Decidida pelo administrador em 30/10/2026.
- Situações do caso: Aberto, Em andamento, Concluído e Arquivado (núcleo D-75).
- "Convertido" não é situação. A transformação de caso em processo é registrada no histórico do caso (`caso_linha_tempo`), com quem fez, data e hora. O caso também guarda `convertido_em` e `convertido_por`.
- O filtro "Convertidos" (D-23b) usa o processo gerado pelo caso.

## D41 — Tela de listas em Configurações
Decidida pelo administrador em 30/10/2026. Antecipa para a Fase 2 a tela prevista na D38.
- Em Configurações > Sistema, a tela "Listas do sistema" permite incluir, editar, desativar e excluir (com motivo) áreas, tratamentos e qualificações.
- Só administradores veem e usam a tela (permissão Configurações > Editar, D35).
- Nomes não se repetem, mesmo com acento ou maiúscula diferente. Item desativado continua nos registros antigos, mas sai das opções de escolha.
- A qualificação de cliente ativa não pode ser desativada nem excluída se for a única: casos e processos precisam dela (D39).

## D42 — Publicação sem processo e tipos de prazo
Decidida pelo administrador em 30/10/2026. Ajusta a D-107 do núcleo.
- Publicação que chega sem processo cadastrado gera notificação para todos os Administradores e Advogados Principais ativos, para identificar e cadastrar o processo. Se o processo já existe com o mesmo número CNJ, falta só o vínculo e não há notificação.
- Existem dois tipos de prazo: o **prazo da tarefa** (a data da própria tarefa, E4) e o **prazo processual** (tabela `prazos`).
- O prazo processual nasce de uma **publicação**, de um **andamento processual** (tabela `andamentos`, movimentações do processo) ou é lançado à mão. Por isso a publicação de origem é opcional.

## D43 — Estados do prazo editáveis
Decidida pelo administrador em 30/10/2026. Atende à D-84 do núcleo ("possibilidade de acrescentar estados").
- Os estados do prazo ficam na tela de Listas em Configurações (`estados_prazo`), e o administrador pode acrescentar novos.
- Os cinco estados do sistema (Aberto, Cumprido, Perdido, Suspenso, Cancelado) podem ser renomeados, mas não excluídos nem desativados, porque têm efeito no sistema.
- Todo prazo nasce Aberto.

## D44 — Reabrir tarefa concluída
Decidida pelo administrador em 30/10/2026. Segue a especificação funcional (7.4) no lugar da D-45 do núcleo ("concluída é irreversível").
- Tarefa concluída pode ser reaberta só por Administrador ou Advogado Principal, com motivo obrigatório, registrado na auditoria.
- Tarefa "feita" (ainda não concluída) volta a pendente por qualquer envolvido: responsável, quem criou, Administrador ou Advogado Principal.
- A tarefa "Inicial" do caso (núcleo D-87 a D-89) nasce sempre com prioridade Alta, na lista "Iniciais".
- Continuam valendo: marcar como feita é do responsável; concluir é de Administrador ou Advogado Principal; ao marcar como feita, todos eles são avisados, e a primeira conclusão encerra a conferência (núcleo D-44, D-53).

## D45 — Relatórios com dados financeiros
Decidida pelo administrador em 30/10/2026. Ajusta a D35.
- O financeiro alimenta os relatórios. Os relatórios com valores (Advogado, Cliente, Indicação, Honorários e Impostos) são vistos só por Administrador e Advogado Principal (módulo "Relatórios financeiros").
- Os demais relatórios (Área, Audiências, Estagiário, Tarefas e Atendimentos) seguem a D35: Administrador, Advogado Principal e Financeiro.

## D46 — Retenção de honorários por processo
Decidida pelo administrador em 30/10/2026. Detalha as D20 e D22.
- A retenção vale só para os honorários do processo (ou caso) em que o usuário tem tarefa ou prazo que perdeu a data.
- Ficam retidos os honorários ainda não pagos desse processo: os já previstos antes do atraso e os que entrarem depois.
- Honorários de processos sem atraso continuam liberados e podem ser pagos normalmente.
- Ao liberar o bloqueio, sem outro atraso no mesmo processo, os valores retidos ali são liberados e o administrador recebe o total a pagar (D24).

## D47 — Fluxos de tarefas e sugestões
Implementação das D10 e D15 e da D-63b do núcleo, registrada em 30/10/2026.
- Fluxo = gatilho + condição opcional + ações em ordem. Gatilhos: proposta aceita, caso aberto, caso convertido em processo, processo cadastrado, publicação recebida, audiência designada, tarefa concluída.
- Ações: criar tarefa (para os responsáveis do processo, caso ou atendimento, ou para usuários escolhidos), sugerir prazo e notificar perfis.
- O fluxo **não cria prazo**: a ação "sugerir prazo" gera uma sugestão, e o prazo só nasce quando uma pessoa confirma, informando responsável e datas (D15; núcleo D-10). A revisão 1.1 previa a ação "criar prazo"; ela foi trocada por "sugerir prazo".
- Sugestões da IA ou dos fluxos são confirmadas, editadas ou descartadas por uma pessoa (núcleo D-106).
- Os fluxos rodam no worker de fila, depois do commit. Cada execução fica registrada, com o resultado ou o erro.
- Só o administrador cria, desliga e religa fluxos (núcleo D-63b). As telas entram na Fase 3 (Configurações > Fluxos de tarefas).

## D48 — Margem de dois dias úteis na sugestão de prazo
Decidida pelo administrador em 30/10/2026 e aperfeiçoada no mesmo dia.
- Toda sugestão de prazo (da IA ou de fluxo) vence sempre **2 dias úteis antes** do vencimento legal, qualquer que seja a contagem do prazo (dias úteis ou corridos). Ex.: legal terça 24/11 → sugerido sexta 20/11.
- Dias úteis pulam sábados, domingos e os dias sem expediente cadastrados (`feriados`) de abrangência nacional ou do tribunal do processo. Com o feriado nacional de 20/11 cadastrado, o mesmo exemplo vai para quinta 19/11. Feriados estaduais e municipais entram com o cálculo de prazos da Fase 3.
- Os dias acompanham: em dias úteis, 2 a menos (15 → 13); em dias corridos, a distância entre o início e o novo vencimento. Nunca menos que 1 dia.
- Os valores legais ficam guardados na sugestão (`dias_legais`, `data_fim_legal`), para conferência.
- Quem confirma pode ajustar; confirmado sem ajuste, o prazo nasce com a margem.

## D49 — Topbar
Decidida pelo administrador em 30/10/2026. Completa a tarefa D2.
- **Busca global**: a partir do 2º caractere, 300 ms depois da última tecla, sem Enter, ignorando acentos. Procura em contatos (nome, CPF/CNPJ), processos (número CNJ, tipo de ação, nome de cliente ou parte), casos e tarefas, respeitando as permissões (módulo e registro).
- **Tamanho da fonte**: botões A− e A+, sem limite (só nunca abaixo de 1 px), e um botão com o tamanho atual que volta ao normal (16 px). A escolha fica salva no navegador e vale também na tela de entrada.
- **Botão "+"**, como no Astrea: nova tarefa, novo evento e nova audiência. As telas de cadastro entram na Fase 3.
- **Sino de notificações**: contador de não lidas, as últimas 8, "marcar todas como lidas" e a página Notificações (também no menu).
- **Cronômetro**: mostra o tempo do cronômetro ativo, correndo, com o botão Parar. Iniciar fica na tela de Timesheet (Fase 3), porque exige escolher tarefa e processo ou caso.

## D50 — Perfil do usuário obrigatório
Decidida pelo administrador em 30/10/2026 (revisão F2).
- Usuário novo não tem perfil padrão: o administrador sempre escolhe o perfil ao criar.
- Não existe política global de 2FA: o 2FA é obrigatório para todos, com dispensa individual (D33).

## D51 — Quem opera o financeiro
Decidida pelo administrador em 30/10/2026 (revisão F2). Ajusta a especificação 7.2 e as D17, D20 e D-114, que citavam só o administrador.
- Administrador, Advogado Principal e Financeiro (se houver usuário com esse perfil): criam, editam e veem as regras de rateio; escolhem a regra do caso, do processo ou do lançamento; dão baixa em pagamentos; pagam honorários; liberam bloqueios.
- Esses três perfis veem todas as linhas do rateio. Os demais beneficiários continuam vendo só a própria linha.

## D52 — Centavos do rateio
Decidida pelo administrador em 30/10/2026 (revisão F2, corrigida no mesmo dia).
- Cada parte do rateio é arredondada para baixo, em centavos.
- O centavo que sobra vai para o beneficiário com a **menor porcentagem**, seja usuário ou contato externo (ex.: quem indicou). No empate, vai para o primeiro deles na regra.
- Ex.: R$ 1.000,01 em 50/30/20, com os 20% de quem indicou → 500,00 + 300,00 + 200,01.

## D53 — Nome de empresa como digitado
Decidida pelo administrador em 30/10/2026 (Fase 3, bloco A). Ajusta a especificação 8.7, que pedia pessoa jurídica em maiúsculas.
- Razão social e nome fantasia de pessoa jurídica ficam exatamente como foram digitados, em maiúsculas ou minúsculas.
- Pessoa física continua normalizada: Title Case, partículas em minúsculas, acentos preservados.

## D54 — Publicações de processo restrito e OABs monitoradas
Decidida pelo administrador em 30/10/2026 (Fase 3, bloco B4). Ajusta a núcleo D-66 só para publicações.
- Toda publicação aparece na lista de Publicações e na ficha dela, também a de processo restrito. O processo continua restrito: a ficha dele, as partes e o restante seguem a D-66.
- Trata a publicação de processo restrito quem vê o processo ou quem recebe a OAB pela qual ela foi encontrada.
- Em Configurações › Integrações › OABs monitoradas, o administrador cadastra os advogados (do escritório ou de fora) e as sociedades de advogados pesquisados nos canais, e diz quem recebe as publicações de cada OAB.
- O advogado do escritório usa a OAB do próprio cadastro de usuário; nesse caso, basta dizer quem recebe.
- Publicação com processo cadastrado pelo mesmo número CNJ é vinculada sozinha e aparece na linha do tempo do processo (ajusta a D42).

## D55 — Aviso de prazo e audiência
Decidida pelo administrador em 30/10/2026 (Fase 3, bloco C2). Ajusta a núcleo D-27 e a D-86a.
- O aviso de prazo ao responsável vem dois dias úteis antes do fim, uma vez por versão do prazo.
- Audiência realizada não exige relato; tem um campo de anotações opcional. Adiada ou cancelada exige o motivo.
- Ao criar audiência, o sistema sugere tarefas conforme o tipo (conciliação, instrução, una, julgamento, oitiva) e o polo do cliente, com os prazos da lei citados; o usuário escolhe, ajusta a data e cria.

## D56 — O que a Agenda mostra e a tabela de eventos
Decidida pelo administrador em 31/10/2026 (Fase 3, bloco C3). Ajusta a núcleo D-23a.
- A Agenda mostra eventos, audiências, prazos e tarefas, cada um com uma cor, e um filtro de tipo. O atendimento continua fora (D-23a).
- Nova tabela `eventos` (com `evento_usuario`): título, início e fim ou dia inteiro, local, link do Meet, descrição, vínculo opcional com processo, caso ou atendimento, responsáveis e situação (agendado, realizado, cancelado). O agendamento do atendimento é um evento ligado a ele (D-77).

## D57 — Agenda: visões, etiquetas e Google Agenda
Decidida pelo administrador em 31/10/2026 (Fase 3, bloco C3).
- A Agenda tem as visões Lista (com início e fim escolhidos, até um ano), Dia, Semana, Mês e Ano. A lista de Tarefas tem o mesmo filtro de período.
- Etiquetas: marcadores livres em eventos, tarefas e processos, criados no próprio formulário ou em Configurações › Sistema. Prazos e audiências usam as do processo. Filtro por etiqueta na Agenda e nas listas de Tarefas e Processos.
- Google Agenda: botão "Adicionar ao Google Agenda" em cada evento, audiência e prazo, e assinatura automática por usuário (endereço secreto no formato iCalendar, que o Google lê sozinho). A assinatura fica ligada nos dois ambientes, dev e produção (revisto pelo administrador em 31/10/2026; desliga com `AGENDA_ASSINATURA=false`); só o hash da chave é gravado, gerar de novo invalida o anterior.

## D58 — OneDrive antecipado, pastas reais e nunca apagar
Decidida pelo administrador em 31/10/2026. Antecipa da Fase 4 a ligação com o OneDrive e a tela Arquivos; depois a Fase 3 continua do C4 (Timesheet).
- Conta Microsoft 365 empresarial do escritório, app "Holocron" no Entra ID com permissões delegadas `Files.ReadWrite`, `offline_access` e `User.Read`. Credenciais só no `.env` de cada ambiente (`ONEDRIVE_CLIENT_ID`, `ONEDRIVE_TENANT_ID`, `ONEDRIVE_CLIENT_SECRET`), um segredo por ambiente.
- O dev usa as mesmas pastas da produção (exceção à regra "dados de produção não vão para o dev", decidida pelo administrador). Enquanto a produção não estiver no ar, o dev grava (`ONEDRIVE_SOMENTE_LEITURA=false`), para validar. Quando a produção entrar no ar, o dev passa a só ler (`ONEDRIVE_SOMENTE_LEITURA=true`).
- Regra fixa, nos dois ambientes: nenhum arquivo ou pasta é apagado pelo Holocron ou por seus usuários. Enviar com o mesmo nome sobrescreve, e o OneDrive guarda a versão anterior; cada envio e sobrescrita vai para a auditoria.
- Pastas: raiz escolhida pelo administrador; dentro de PROCESSOS, a pasta de cada área. Várias áreas podem dividir a mesma pasta e o mesmo prefixo (hoje: Criminal em "CR - CRIMINAL"; as demais em "N - NOVOS"). O próximo número parte do maior que já existe na pasta (N153 → N154; CR001.3 → CR001.4). Clientes antigos são vinculados às pastas existentes, sem duplicar.
- Arquivos funciona como um explorador dentro do Holocron: abrir (pré-visualização na própria tela, sem ir ao site do OneDrive), baixar, versões, enviar, criar pasta, mover e renomear. Não há opção de abrir no OneDrive nem de excluir. A estrutura (raiz, PROCESSOS, pastas das áreas e as pastas ligadas a clientes e processos) não é movida nem renomeada pelo Holocron. Cada envio, sobrescrita, movimento, renomeação e pasta criada vai para a auditoria.
- Próximo número por prefixo definido pelo administrador (hoje N313 e CR036); vale o maior entre ele e o que já existe na pasta.
- O vínculo dos clientes antigos fica só em conferência até a importação do sistema antigo.

## D59 — Compartilhar pastas e arquivos pelo Holocron
Decidida pelo administrador em 31/10/2026.
- Em Arquivos, qualquer pasta ou arquivo pode ser compartilhado: por link (copiado no próprio Holocron) ou por convite a e-mails específicos, que o OneDrive envia.
- Permissão escolhida a cada vez: só leitura (visualizar e baixar) ou leitura e escrita. O link pode ser para qualquer pessoa com o link ou só para quem é do escritório; a política do Microsoft 365 do escritório pode bloquear o link para qualquer pessoa.
- Só o Administrador e o Advogado Principal compartilham, por serem arquivos de clientes. A tela mostra quem já tem acesso e permite desativar um link ou convite: isso só corta o acesso e não apaga arquivo (D58 continua valendo).
- Cada link, convite e desativação vai para a auditoria.

## D60 — Quem vê o quê em Arquivos e explorador
Decidida pelo administrador em 31/10/2026 (aplica a especificação 8.6).
- Administrador e Advogado Principal veem toda a raiz do OneDrive.
- Os demais veem, automaticamente, a pasta do cliente de cada processo em que estão associados, e as pastas que o administrador libera no cadastro do usuário (Usuários › Pastas em Arquivos), por exemplo PLANILHAS, D - DJURIC & DJURIC e DFF. Revogar só corta o acesso pelo Holocron. Pastas de processo restrito que o usuário não vê ficam escondidas. Na raiz, quem não vê tudo só lista as suas pastas; não envia nem cria nada ali.
- Arquivos é um explorador: árvore de pastas, caminho clicável, arrastar e soltar para mover (com confirmação) e para enviar arquivos do computador. Sem botão "Mover" e sem "Abrir no OneDrive".
- A lista mostra a data de criação ou atualização; quem alterou fica nas versões.
- Arquivos do Office têm "Editar online" (Office Online) e "Editar no computador" (programa instalado); os dois salvam no mesmo arquivo do OneDrive, que guarda as versões.

## D61 — Várias pastas por cliente ou processo e pasta de modelos
Decidida pelo administrador em 31/10/2026.
- Com o tempo, clientes mudaram de pasta no OneDrive (ex.: R019 → D185 → DFF049 → N137). Cada contato ou processo tem uma pasta atual e quantas pastas anteriores precisar.
- A atual recebe o que é novo (envios e pastas de processos). As anteriores ficam como estão; nada é movido.
- Em Arquivos, a pasta do cliente mostra todas as pastas associadas; o administrador associa (navegando no OneDrive), torna atual ou desassocia. Desassociar só desfaz a ligação; a pasta continua no OneDrive.
- Quem está associado a um processo vê todas as pastas do cliente e do processo (complementa D60).
- A pasta de modelos de documentos é escolhida em Configurações › Integrações › OneDrive (sem escolha, DOCUMENTOS › MODELOS).

## D62 — Importação do Astrea
Decidida pelo administrador em 31/10/2026.
- Entram contatos, processos (com casos e atendimentos), partes, tarefas com comentários, eventos, audiências, publicações e todos os históricos. O financeiro não entra.
- Comando `astrea:importar` com as pastas do backup em ordem (total, depois diferenciais). Pode rodar de novo: o de-para (`importacoes_externas`) atualiza sem duplicar.
- Durante a importação não são criadas pastas no OneDrive, nem disparados workflows e avisos em massa; a auditoria registra cada registro e um resumo, e os andamentos entram em lote.
- Teste no dev só com a cópia fictícia (`astrea:anonimizar`, gerada no computador do administrador). Os dados reais só em produção, depois de backup.
- As pastas antigas são associadas na conferência (Configurações › Integrações › OneDrive › Clientes antigos), pelas pastas com os códigos dos processos do cliente, confirmadas em lote.
## Impacto no modelo e nas tarefas (D26 a D28)
- Mensagens internas: incluir `processo_id` (nullable), com o mesmo comportamento de e-mail.
- `emails_sincronizados`: incluir `direcao` (recebido ou enviado), `alias_id`, `usuario_id`, `thread_id`, `processo_id` (nullable) e `lixeira` (soft delete).
- Tabela de auditoria: incluir a ação `visualizar_email_alheio`.
- Tarefas da Fase 2 (bloco E7) e Fase 4 (integração Webmail) devem ser atualizadas para refletir estas decisões.

## D63 — Cofre de códigos TOTP de sistemas de terceiros
Decidida pelo administrador em 05/11/2026. Número D63 porque D26 a D28 já estão em uso (e-mails e mensagens) e a numeração vai até D62.
- Guarda as contas de acesso que o escritório usa em sistemas de terceiros (tribunais, portais, bancos etc.) e gera os códigos TOTP delas dentro do Holocron. Não se confunde com o 2FA de entrada no Holocron (D33 e C2).
- Visibilidade: o código é visto pelo dono do cadastro, pelo Administrador e por quem recebeu compartilhamento. Compartilhar é uma ação de dono ou administrador, registrada em auditoria. Nenhum outro perfil vê a conta.
- Segredo criptografado no banco com o cast `encrypted` (mesma `APP_KEY` dos segredos de 2FA e das senhas de e-mail). O segredo nunca vai ao navegador: a tela recebe só o código e os segundos restantes.
- Cada geração de código é auditada (usuário, conta e data, D14). Exclusão é lógica, com o fluxo de `solicitacoes_exclusao`.
- Segredos de produção não são copiados para o dev (regra de dados fictícios do CLAUDE.md).
- Pontos em aberto: habilidades de permissão (D35), fase de entrega e se o bloqueio por tentativas (D30) vale também para a geração de códigos.

## Decisões de 06/11/2026 (plano de implementação aprovado)
Registro completo do plano em `C:\Users\tomas\.claude\plans\cozy-brewing-valley.md`. Cada etapa só começa com o aval do administrador.

- **D64 — Aparência única em preto e cinza.** Substitui a D36 (sidebar areia, acento oliva). Sem temas, sem cores por item. Paleta: página e blocos `#FFFFFF`; listas e filtros `#EBEBEB`; passar o mouse `#DCDCDC`; cabeçalho de tabela `#CFCFCF`; borda fina `#D0D0D0`; item ativo `#4B4B4B` com texto branco; texto `#000000` e `#595959`. Tabelas e blocos com borda fina cinza claro; títulos de tabelas e blocos em maiúsculas e negrito. Cores de sentido mantidas (vermelho, verde, amarelo) para erro, aprovação, atrasado, em dia e a concluir. A página Aparência fica só com Cores da agenda e Painel do Início.
- **D65 — Caso e Processo com um registro e etapas.** Caso é o processo na etapa Fazer. Protocolar leva a Em andamento; voltar a Caso mantém o CNJ e o tipo. Tipo derivado do CNJ (Judicial ou Extrajudicial). Um Caso pode gerar vários processos; os demais (recurso, desdobramento, apenso) ficam ligados pelos vínculos existentes.
- **D66 — Três portas de entrada.** Pelo atendimento (com aceite), direto como Caso (cliente já cadastrado) ou direto como Processo. Atendimento não é obrigatório.
- **D67 — Um atendimento, vários casos ou processos.** Coluna `atendimento_id` em processos (a ser autorizada). Valor de proposta e contrato por processo quando houver diferença; caso contrário, um valor para todos.
- **D68 — Contrato e procuração sem aceite.** Gerados pelo Gerador em Documentos, com lançamento no Financeiro preenchido na própria tela.
- **D69 — DataJud sobrescreve a capa.** A movimentação oficial sobrescreve os campos da capa, inclusive os editados à mão; o campo continua editável. Consulta ao DataJud na hora ao informar o CNJ; publicações do DJEN desde a data de distribuição.
- **D70 — Astrea.** Caso Ativo vira Caso (Fazer, Ativo). Caso Inativo vira Processo Extrajudicial concluído (Concluído, Encerrado, com a data de encerramento). Processos Ativos vão a Em andamento; inativos a Concluído, situação Encerrado.
- **D71 — Importação isolada de usuários e e-mail.** Nenhuma importação cria, altera, restaura ou exclui usuários já existentes ou excluídos, nem toca em aliases, configurações de e-mail ou e-mails sincronizados. Contatos ligados a usuários não são alterados.
- **D72 — Contatos responsáveis por empresa.** Pessoas marcadas como responsáveis entram junto com a empresa, com a mesma qualificação. Remover a empresa não remove as pessoas.
- **D73 — Foto de contato.** Mesmo padrão da foto do usuário, em subpasta `contatos` dentro do volume existente. Exibida na ficha, no cadastro e na lista. Quem pode editar o contato pode trocar a foto.
- **D74 — Movimentação processual.** Uma linha por movimentação, com texto completo. Abrir marca como lida só para quem abriu; some da lista dele. Janela de 7 dias mantida.
- **D75 — Notificações.** O sino mostra só as não lidas; abrir marca como lida. Lidas ficam na página Notificações.
- **D76 — Authenticator auditado.** Auditam-se abrir a chave, copiar o código e compartilhar ou remover acesso. Renovação automática não gera registro. Relatório Authenticator só para administrador, com filtros por chave, usuário e data. IP real do usuário na auditoria.
- **D77 — Mensagens.** Formulário de e-mail sempre visível, desativado sem alias. Campo Cco. Mensagens internas com foto, nome em negrito e última mensagem, inclusive no widget flutuante.
- **D78 — Relatórios.** Só Advogado Principal e Administrador (padrão da matriz; o administrador ajusta os dados existentes em Permissões).
- **D79 — Menu Configurações.** Mostra só o título principal de cada item; sem lista de abas no painel lateral.

## Decisão de 07/11/2026 — prazo e tarefa com vários responsáveis
- Altera a regra "prazo tem responsável único" (D08 e CLAUDE.md). Prazo e tarefa podem ter um ou mais responsáveis; qualquer usuário marcado é responsável e vê o prazo ou a tarefa.
- Estrutura: tabela `prazo_responsaveis` (autorizada em 07/11/2026). A coluna `prazos.responsavel_id` continua por compatibilidade e sai numa publicação seguinte.
- Pendente: telas (filtros e listas com múltipla escolha), notificações e recálculo para todos os responsáveis.

## Decisão de 07/11/2026 — retenção de honorários por atraso (vigência)
- A regra de bloqueio geral (tarefa atrasada bloqueia todos os honorários, exceto salário) só vale a partir de 01/01/2027.
- Até 31/12/2026, vale somente o bloqueio do honorário do processo cadastrado, como hoje.
- A regra ainda não foi implementada; a implementação deve ser condicionada à data de início.

## Decisão de 07/11/2026 — fotos no storage privado (altera D02 apenas para fotos)
- Fotos de contatos e de usuários ficam no storage privado do Laravel (disco `local`, pastas `fotos-contatos` e `fotos-usuarios`), e não no OneDrive. Só o caminho vai para o banco (`contatos.foto_caminho`, `users.foto_caminho`).
- Limite de 2 MB, formatos JPG, PNG e WEBP. Aprovado pelo administrador em 07/11/2026.
- Os demais arquivos continuam no OneDrive (D02 mantido).

## Fontes de andamentos e publicações (verificado em 07/11/2026)
- Não existe fonte DJE separada. O DJEN (Diário de Justiça Eletrônico Nacional) já traz as comunicações do Diário de Justiça, com o meio identificado.
- Movimentações processuais vêm do DataJud (`Andamento`, fonte `datajud`). Comunicações e publicações vêm do DJEN (`Publicacao`, fonte `djen`).
- Itens importados do Astrea ficam com a fonte `astrea`, sem reclassificação.
- Pendente: comparar DataJud x DJEN para um mesmo CNJ quando o limite do DataJud liberar (checagem de dados, não bloqueia telas).

## Resultado da comparação DataJud x DJEN (07/11/2026)
- CNJ 0805514-80.2023.8.19.0068: DataJud traz 11 movimentações (2024), batendo com o histórico do Astrea; DJEN traz 9 comunicações (2025 e 2026) que o DataJud não tem.
- CNJ 3000597-92.2026.8.19.0068: DataJud traz 14 movimentações (abr. a jun./2026); DJEN traz 3 comunicações, a mais recente (07/10/2026) fora do DataJud.
- Decisão: as duas fontes se complementam. Movimentações vêm do DataJud, comunicações do DJEN, combinadas por data sem duplicar.

## Mapeamento das situações do caso (D40), aprovado em 07/11/2026
- Aberto: etapa Fazer, situação Ativo.
- Em andamento: etapa Em andamento, situação Ativo.
- Concluído: etapa Concluído, situação Encerrado (inativo do Astrea, D70).
- Arquivado: situação Arquivado.
- "Suspenso" não existe no sistema e foi removido da situação do processo (nenhum processo usava).
## D60 — E-mail de acesso e principal de comunicações
Data: 08/11/2026.

- `users.email` é o **e-mail de acesso**: login, recuperação de senha e 2FA. Não muda por esta regra.
- O **principal de comunicações** é o e-mail marcado como `comunicacao` em `usuario_emails`. Só pode existir um por usuário. Sem ele, usa o e-mail de acesso.
- Os resumos (07h e 18h) vão para o principal de comunicações mais os e-mails pessoais com cópia marcada. E-mail pessoal sem cópia não recebe resumo.
- Não há envio por evento: avisos internos continuam só no sistema e entram nos resumos.
- Cada usuário escolhe o principal no próprio perfil (`/perfil/emails`). A troca do e-mail de acesso continua só pelo administrador.

## D61 — Permissões por item do menu e por usuário
Data: 08/11/2026.

- Cada item do menu tem uma linha em Configurações › Permissões, agrupada no mesmo bloco do menu (recolhível). A chave do item é `menu.<grupo>-<item>` e a ação é "acessar".
- Módulos continuam valendo para criar, editar e excluir. Um módulo usado por vários itens aparece em todas as linhas, mas só é editado na primeira.
- Três abas: **Perfis** (matriz por perfil), **Contas** (lista de usuários) e **Permissões do usuário** (exceções de uma conta).
- Exceção por usuário: "Padrão" segue o perfil; "Liberar" e "Remover" valem só para aquela conta. Fica em `permissoes_usuario`.
- Um item só aparece no menu e só abre pela URL se o módulo e o item estiverem liberados para o usuário (middleware `ExigirItemDoMenu`).
- O administrador tem todas as permissões e não recebe exceções (regra mantida).

## D62 — Imagens dos disparos de e-mail (exceção ao D02, só para imagens)
Data: 09/11/2026.

- O D02 continua valendo para os arquivos do escritório (OneDrive). Esta decisão só vale para as imagens do editor de disparos de e-mail (logomarcas e imagens do texto).
- As imagens são gravadas no disco `public`, na pasta `disparos/imagens/`, com nome aleatório (UUID). O endereço é público, e quem tiver o link consegue abrir a imagem. Foi a escolha do administrador (09/11/2026).
- Aceitas: png, jpg, gif e webp, até 2 MB. Só o administrador envia.
- Cada envio fica na auditoria (criação, com o caminho do arquivo).
- Precisa do link de `storage` (`php artisan storage:link`) em cada ambiente, para o endereço público funcionar.

## D63 — Meio e forma de pagamento; valor recebido (Fase 3 do fluxo de atendimento)
Data: 09/11/2026.

- **Meio de pagamento** é como o cliente pagou (cartão de crédito, cartão de débito, Pix, transferência bancária, retenção em conta, boleto bancário, dinheiro, cheque). Tabela `meios_pagamento` (antiga `formas_pagamento`, renomeada), coluna `lancamentos.meio_pagamento_id`.
- **Forma de pagamento** é como o honorário foi combinado: inicial; inicial + parcelamento; inicial + % de êxito; sem inicial + % de êxito; à vista; sem cobrança (pro bono). Tabela `formas_pagamento` (nova), com o tipo da cobrança, coluna `lancamentos.forma_pagamento_id`. Ambas se editam em Configurações › Financeiro.
- Pro bono não gera lançamento de honorário. Forma com êxito usa o percentual do processo (D-êxito).
- **Valor cobrado** (`lancamentos.valor`) é o que o responsável lança. **Valor recebido** (`lancamentos.valor_recebido`) é o que entrou de fato, já sem taxas bancárias e de crédito. A diferença não é cobrada do cliente. Em branco, vale o cobrado. Não se informa num lançamento parcelado.

## D64 — Rateio de honorário sobre o valor recebido
Data: 09/11/2026.

- A base do rateio dos honorários é o valor recebido, quando informado; sem ele, o valor cobrado. Os descontos de retenção continuam sendo abatidos antes (D52).
- O rateio é congelado no lançamento (D07). Um lançamento que já tem rateio não é recalculado quando o valor recebido muda depois.

## D65 — Assinaturas das testemunhas e do advogado (Fase 5)
Data: 09/11/2026.

- As assinaturas (PNG) ficam no disco privado do servidor (`storage/app/private/assinaturas/`), sem endereço público. É exceção ao D02 só para essas imagens, como o D62 para as imagens dos disparos. Escolha do administrador, por ser o caminho mais seguro: o OneDrive expõe o arquivo a quem tiver acesso à pasta.
- Cada usuário tem a marca "pode ser testemunha" e a sua assinatura. Duas testemunhas padrão ficam em Configurações › Escritório › Testemunhas; na geração, o responsável pode trocar.
- No contrato e na procuração, a assinatura entra no .docx como imagem, onde o modelo tem as etiquetas `${assinatura.advogado}`, `${assinatura.testemunha1}` e `${assinatura.testemunha2}`. Quem não tem assinatura cadastrada fica só com o texto.
- O PDF sai da conversão do OneDrive. Experimento B (carimbo sobre o PDF) fica para comparação, com nova biblioteca só depois de aprovação.
