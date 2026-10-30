# Divergências da Fase 2

Diferenças entre o que foi implementado e os documentos de referência (`decisoes-v7`, `contexto-v0.2`, `modelo-dados-revisao-1.1` e `modelo-dados-v1.0`). Nada foi corrigido em silêncio: cada item tem a origem e quem decidiu.

Situação: **revisada pelo administrador em 30/10/2026** (tarefa F2). Os itens "a confirmar" foram decididos (D50 a D52) e as escolhas técnicas foram aceitas. Os itens "Pendente" ficam para as fases indicadas.

## Auditoria (B3)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 1 | Modelo 1.0, 6.1: tabela `log_auditoria` | `logs_auditoria` | Convenção do CLAUDE.md: tabelas no plural | Administrador, 30/10/2026 |
| 2 | Modelo 1.0, 6.1: `usuario_id` NOT NULL | `usuario_id` aceita nulo, com nova coluna `email_informado` | Tentativa de login falha pode não ter usuário (e-mail inexistente); ações do worker não têm usuário | Administrador, 30/10/2026 |
| 3 | Modelo 1.1, 6: lista de ações sem restauração | Ação `restaurar` incluída | Restauração é ação sensível do administrador (contexto 7.4) | Administrador, 30/10/2026 |
| 4 | Modelo 1.0, 6.1: `entidade_id` uuid | `entidade_id` bigint e nova coluna `entidade_codigo_publico` (uuid) | D01 trocou as chaves primárias para bigint, com `codigo_publico` nas entidades expostas | Consequência de D01 |
| 5 | Modelo 1.0, 6.1: sem ambiente | Nova coluna `ambiente` (`dev`, `prod`) | Banco de auditoria único para os dois ambientes | Administrador, 30/10/2026 (`infraestrutura-vps.md`) |
| 6 | Modelo 1.0, 6.1: `acao` enum | `acao` string(40), validada pelo enum `App\Enums\AcaoAuditoria` | Acrescentar uma ação não exige ALTER TABLE, que o usuário de auditoria não tem fora de migrações | Implementação, aceita pelo administrador em 30/10/2026 |
| 7 | CLAUDE.md: toda entidade tem timestamps e campos de exclusão | `logs_auditoria` tem só `criado_em`, sem `updated_at` nem campos de exclusão | Registro imutável: só aceita inclusão | Implementação, aceita pelo administrador em 30/10/2026 |
| 8 | Decisões complementares: ação `visualizar_email_alheio` | Incluída | Já prevista em `decisoes-complementares.md` (D26 a D28), ausente do modelo 1.1 | Documento complementar |

## Base das entidades (B1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 9 | Contexto 3.1: toda entidade tem `deleted_at`, `excluido_por`, `excluido_em`, `motivo_exclusao` | Exclusão sem motivo é bloqueada | O motivo só tem valor se for sempre preenchido | Implementação, aceita pelo administrador em 30/10/2026 |
| 10 | Contexto 7.4: hard delete só com aprovação do administrador, via `solicitacoes_exclusao` | Bloqueado no código: exclusão definitiva fora do serviço `ExclusoesDefinitivas` é recusada; a aprovação é só do administrador e vai para a auditoria. Restauração por usuário logado também só pelo administrador | — | Implementado na E7 |

## Autenticação (C1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 11 | Documentos não definiam regra de senha | Mínimo de 8 caracteres, com pelo menos uma maiúscula e um caractere especial | Registrada como D29 | Administrador, 30/10/2026 |
| 12 | Documentos não definiam limite de tentativas | 5 tentativas erradas por e-mail e IP bloqueiam a entrada por 1 minuto | Registrada como D30 | Administrador, 30/10/2026 |
| 13 | Especificação 1: usuário "ativo" | Coluna `ativo` em `users`. Usuário inativo não entra, e a tentativa é auditada como falha | Registrada como D31 | Administrador, 30/10/2026 |
| 14 | CLAUDE.md: usar a tabela nativa `users` | Mantidas as colunas nativas em inglês (`name`, `email`, `password`) | Compatibilidade com a autenticação do Laravel | Implementação, aceita pelo administrador em 30/10/2026 |
| 15 | Especificação: recuperação de senha exige código do autenticador | Recuperação só pelo link do e-mail. A entrada seguinte exige o 2FA | Registrada como D34 | Administrador, 30/10/2026 |

## Verificação em duas etapas (C2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 16 | Especificação: administrador habilita e desabilita 2FA por usuário. CLAUDE.md: 2FA obrigatório para todos | Obrigatório por padrão. O administrador pode dispensar ou zerar o 2FA de um usuário, com motivo e auditoria | Registrada como D33 | Administrador, 30/10/2026 |
| 17 | Documentos não definem quantos códigos de recuperação | 8 códigos, cada um vale uma vez, guardados só como hash bcrypt | Padrão de mercado | Implementação, aceita pelo administrador em 30/10/2026 |
| 18 | Documentos não definem limite de tentativas do código | Mesmo limite do D30: 5 códigos errados bloqueiam por 1 minuto, com auditoria | Coerência com D30 | Implementação, aceita pelo administrador em 30/10/2026 |
| 19 | Especificação: alteração de senha exige código do autenticador | Tela provisória em `/conta/senha`, que pede senha atual e código | A tela definitiva de perfil entra na Fase 3 | Implementação, aceita pelo administrador em 30/10/2026 |
| 20 | Gerar novos códigos de recuperação e zerar o 2FA de quem perdeu o celular | Telas provisórias: `/conta/seguranca` (usuário) e `/usuarios` (administrador) | O cadastro completo de usuários entra na Fase 3 | Administrador, 30/10/2026 |
| 21 | Especificação: política global de 2FA configurável | Não existe; só a dispensa por usuário (D33) | Decisão do administrador | D50, administrador, 30/10/2026 |
| 22 | Documentos não definem o perfil padrão de um usuário novo | Sem padrão: o perfil é obrigatório e escolhido pelo administrador | Decisão do administrador | D50, administrador, 30/10/2026 |

## Layout base (D1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 23 | Especificação 4.3: logo em PNG, sem alteração, com fundo preto fundido à sidebar | Logo recebida (`public/images/logo-holocron-claro.png`, texto escuro) no lugar do nome, na sidebar e na tela de entrada, com link para o início. Se a versão para fundo escuro for salva em `public/images/logo-holocron.png`, a sidebar passa a usá-la | Decisão do administrador. A legibilidade no preto será revista na conversa sobre a estética | Administrador, 30/10/2026 |
| 24 | Especificação 4.2: "sans-serif geométrica humanista", sem nome de fonte | Yantramanav (pesos 400, 500 e 700), servida pelo build, sem chamada externa | Escolha do administrador | Administrador, 30/10/2026 |
| 25 | Especificação 5: menu com 7 grupos | Acrescentado o item "Início" no topo do menu | Volta para a página inicial; o estado inicial continua com 18 linhas | Implementação, aceita pelo administrador em 30/10/2026 |
| 26 | Especificação 5: Relatórios e Configurações abrem em coluna secundária | Painel branco, ao lado da sidebar, um de cada vez. Os subgrupos de Configurações aparecem como linha de apoio sob cada item | A especificação não detalha o visual da coluna | Implementação, aceita pelo administrador em 30/10/2026 |
| 27 | Especificação 5: menu com os módulos do sistema | Itens de módulos sem permissão (D35) somem do menu. Itens sem tela pronta abrem a página "em construção" | Coerência com a matriz de permissões | Implementação, aceita pelo administrador em 30/10/2026 |
| 28 | Stack do CLAUDE.md inclui Alpine.js | Alpine.js instalado agora (`alpinejs` no package.json) | Primeira tela que precisa dele | Stack definida no CLAUDE.md |

## Clientes, partes e contatos (E1)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 29 | Tarefa E1 e modelo 1.0: tabelas `clientes`, `partes`, `processo_parte` e `contatos` | Só `contatos` (PF ou PJ, perfil Contato ou Cliente) e `qualificacoes`. O vínculo contato ↔ processo/caso, com a qualificação, entra na E2, junto com as tabelas de processos e casos | Decisões do núcleo D-02, D-03, D-56, D-90, D-93 | D37, administrador, 30/10/2026 |
| 30 | Modelo 1.0, contato.tipo (cliente, parte contrária, advogado, perito, tribunal, fornecedor) | Substituído por `tipo_pessoa` (PF/PJ) e pelo perfil; a função da pessoa vai na qualificação do vínculo | D-90 | D37 |
| 31 | D-61: qualificações editáveis, sem lista inicial | Lista inicial: Cliente, Parte contrária, Terceiro interessado, Representante legal, Testemunha, Perito, Assistente técnico. Só quem é vinculado **como cliente** vira Cliente | D-93 confirmada pelo administrador | Administrador, 30/10/2026 |
| 32 | D-95: tratamento é lista fixa, sem os valores | Tabela `tratamentos`, cadastrada pelo administrador em Configurações; o contato aponta para ela (`tratamento_id`). A tela entra na Fase 3 | Pedido do administrador | D38, administrador, 30/10/2026 |
| 33 | Núcleo: atendimentos (D-77 a D-89), fora da lista do bloco E | Tabelas `atendimentos`, `atendimento_contato`, `atendimento_usuario`, `atendimento_propostas` (versionada), `atendimento_documentos` e `atendimento_registros`, criadas na E2 | Pedido do administrador | D39, administrador, 30/10/2026 |

## Casos e processos (E2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 34 | Revisão 1.1: `casos.cliente_id` NOT NULL | Sem `cliente_id`: os contatos do caso ficam em `caso_contato`, com a qualificação; o cliente é quem tem a qualificação "Cliente" | Consequência da D37 (núcleo D-68, D-72) | D37 |
| 35 | Revisão 1.1: situação do caso "atendimento inicial, em análise, convertido, arquivado". Núcleo D-75: "aberto, em andamento, concluído, arquivado" | Aberto, Em andamento, Concluído, Arquivado. A conversão fica no histórico do caso (`caso_linha_tempo`, antecipada da E7), com autor, data e hora | Decisão do administrador | D40, administrador, 30/10/2026 |
| 36 | Revisão 1.1: `numero_cnj` NOT NULL | Obrigatório e válido só no processo judicial; o extrajudicial fica sem CNJ. Único quando informado | Núcleo D-07 e D-55 | Administrador, 30/10/2026 |
| 37 | Modelo 1.0: `tribunal`, `instancia` e `classe_id` NOT NULL | Opcionais, para caber o processo extrajudicial | Núcleo D-07 | Implementação, aceita pelo administrador em 30/10/2026 |
| 38 | Modelo 1.0: sem nível de acesso, equipe, fase, tipo de ação | `nivel_acesso` (público, privado, equipe), `equipe_id`, `fase`, `tipo_acao` (texto livre) em processos; nível de acesso e equipe também em casos | Núcleo D-57, D-60, D-64, D-70; especificação 8.1 | Implementação, aceita pelo administrador em 30/10/2026 |
| 39 | Caso aberto do atendimento | Só o contato principal do atendimento entra no caso, como Cliente. Os demais são vinculados pelo usuário | Os outros participantes podem não ser clientes (ex.: cônjuge) | Administrador, 30/10/2026 |
| 40 | Áreas sem lista inicial | Cível, Trabalhista, Criminal, Eleitoral, Família e Sucessões, Previdenciário, Tributário, Empresarial, Consumidor, Administrativo | Necessárias para abrir processos; editáveis (D38) | Administrador, 30/10/2026 (por enquanto) |
| 41 | Classes processuais "alinhadas à tabela do CNJ" | Tabela criada, sem carga inicial | A carga da tabela unificada do CNJ fica para a integração (Fase 4) | Pendente |
| 42 | Especificação 8.1: vínculos de recurso, desdobramento e apenso entre processos | Ainda sem tabela | Fora da lista do bloco E | Pendente |
| 43 | Especificação 8.1, Clientes: telefones, e-mails e endereços múltiplos, dados complementares e documentos | `contatos` tem um e-mail, um telefone e um WhatsApp | Fora da lista do bloco E; entra com a ficha do cliente | Pendente para a Fase 3 |
| 44 | Núcleo D-87: aceite da proposta cria o caso com a tarefa "Inicial" de 15 dias | Implementado: o aceite marca a proposta, abre o caso e cria a tarefa Inicial (15 dias corridos, única, com todos os responsáveis do atendimento) | — | Implementado na E4 |
| 45 | Revisão 1.1: `regra_rateio_id` como FK | FK criada na E5, em casos e processos | — | Implementado na E5 |

## Publicações e prazos (E3)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 46 | Modelo 1.0: prazo com uma linha por versão (`prazo_anterior_id`) e tabela `prazo_versao` | Registro único com a versão atual em `prazos`, e todas as versões, inclusive a 1, em `prazo_historico`, imutável. Alterar data ou responsável fora do serviço de prazos é recusado | Especificação 7.4 ("registro único com prazo atual mais histórico") e D08 | Implementação, aceita pelo administrador em 30/10/2026 |
| 47 | Modelo 1.0: `prazo.publicacao_id` NOT NULL | Opcional. O prazo processual nasce de publicação, de andamento (`andamento_id`) ou manual. Uma publicação gera no máximo um prazo | Decisão do administrador | D42, administrador, 30/10/2026 |
| 48 | Modelo 1.0: `status_vinculo` (vinculado, pendente, descartado). Núcleo D-104: não tratada, tratada, descartada | Duas colunas: `vinculo` (pendente ou vinculada, calculado pelo processo) e `situacao` (não tratada, tratada, descartada), com quem tratou e quando | Os dois documentos tratam de coisas diferentes | Implementação, aceita pelo administrador em 30/10/2026 |
| 49 | Modelo 1.0: deduplicação UNIQUE(hash, tribunal, COALESCE(processo, número bruto)) | Coluna `chave_deduplicacao`, única, calculada ao salvar com a mesma regra | Índice por expressão não é igual no MySQL e no SQLite dos testes | Implementação, aceita pelo administrador em 30/10/2026 |
| 50 | Núcleo D-84: estados do prazo, "com possibilidade de acrescentar estados" | Tabela `estados_prazo`, editável na tela de Listas; os cinco do sistema são protegidos | Decisão do administrador | D43, administrador, 30/10/2026 |
| 51 | Núcleo D-85a: só Administrador ou Advogado Principal remarca; qualquer usuário cria a solicitação | Tabela `solicitacoes_remarcacao`, que também servirá às audiências (E4). A aprovação gera nova versão do prazo e vai para a auditoria como "aprovar" | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 52 | Modelo 1.0, 3.5: feriados, mais suspensões e recessos | Tabela `feriados` com tipo (feriado, suspensão, recesso), abrangência (nacional, estadual, municipal, tribunal) e ato normativo. Sem carga inicial | O calendário depende do tribunal e do ano; o cálculo de prazo em dias úteis, com memória de cálculo e confirmação humana, entra na Fase 3 | Pendente |
| 53 | CLAUDE.md: toda entidade tem timestamps e campos de exclusão | `prazo_historico` só tem `criado_em`, sem exclusão | Registro imutável, como a auditoria | Implementação, aceita pelo administrador em 30/10/2026 |
| 54 | Núcleo D-107: publicação sem processo notifica o advogado pelo nome pesquisado e o administrador | Notifica Administradores e Advogados Principais ativos, gravando em `notifications` (tabela padrão do Laravel, chave uuid). A exibição entra com Notificações e a topbar | Decisão do administrador | D42, administrador, 30/10/2026 |
| 55 | Especificação 8.1: andamentos sincronizados do DataJud | Tabela `andamentos` criada já na E3, com deduplicação; a sincronização entra na Fase 4 | Origem do prazo processual (D42) | Implementação, aceita pelo administrador em 30/10/2026 |

## Tarefas, audiências e timesheet (E4)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 56 | Modelo 1.0: tarefa com `titulo`, `descricao` e um `responsavel_id` | `descricao` (obrigatória), `detalhes`, data obrigatória, lista obrigatória e um ou vários responsáveis (`tarefa_usuario`) | Núcleo D-42, D-49, D-89 | Implementação, aceita pelo administrador em 30/10/2026 |
| 57 | Núcleo D-45 x especificação 7.4: reabrir tarefa concluída | Administrador e Advogado Principal reabrem, com motivo e auditoria | Decisão do administrador | D44, administrador, 30/10/2026 |
| 58 | Núcleo D-42: vínculo com processo, caso, atendimento ou nenhum | No máximo um dos três; `prazo_id` também opcional (modelo 1.0) | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 59 | Tarefa Inicial: prioridade e lista não definidas | Sempre prioridade Alta, na lista "Iniciais" (criada sozinha se não existir) | Decisão do administrador | Administrador, 30/10/2026 |
| 60 | Núcleo D-13: tarefa ligada a um andamento do caso ou processo | A tarefa se liga ao processo ou caso; ligação a um andamento específico ainda não existe | Andamentos chegaram na E3; a tela decide como mostrar | Pendente |
| 61 | Núcleo D-46: ao concluir, perguntar se cria outra tarefa | Coluna `tarefa_anterior_id` para encadear o histórico; a pergunta entra com a tela | — | Pendente para a Fase 3 |
| 62 | Modelo 1.0: audiência com `processo_id` NOT NULL | Vinculada a processo **ou** caso (um dos dois) | Especificação 6: "Audiência vinculada a processo ou caso" | Implementação, aceita pelo administrador em 30/10/2026 |
| 63 | Núcleo D-11, D-33: audiência é um Evento da Agenda; evento pode existir sem vínculo | Tabela `audiencias` própria (modelo 1.0, 4.2). A tabela de eventos da Agenda ainda não existe | Agenda não está na lista do bloco E | Pendente |
| 64 | Núcleo D-86a: resultado realizada, adiada ou redesignada | Situação: designada, realizada, adiada, redesignada, cancelada. Remarcação aprovada marca a atual como redesignada e cria nova audiência ligada a ela | Preserva o histórico | Implementação, aceita pelo administrador em 30/10/2026 |
| 65 | Núcleo D-35: audiência recorrente | Coluna `serie` liga as ocorrências; cada uma tem situação própria | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 66 | Especificação 7.5: um cronômetro ativo por usuário | Coluna `cronometro_de`, única, preenchida só enquanto o cronômetro corre. Minutos arredondados ao mais próximo, mínimo 1 | Garante a regra no banco | Implementação, aceita pelo administrador em 30/10/2026 |
| 67 | D20: tarefa ou prazo em atraso bloqueia honorários | Implementado na E5 (comando diário `honorarios:verificar-atrasos`) | — | Implementado na E5 |

## Financeiro (E5)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 68 | Tarefa E5: `lancamentos.regra_rateio_id` NOT NULL bloqueando liberação (D19) | Coluna opcional; o lançamento herda a regra do processo ou do caso. Honorário sem regra não é congelado nem pago até o administrador escolher a regra | NOT NULL impediria registrar o lançamento antes da escolha, e a D19 fala em bloquear o pagamento | Implementação, aceita pelo administrador em 30/10/2026 |
| 69 | Modelo 1.0: rateio sobre qualquer lançamento | Só lançamento marcado como **honorário** (receita) passa pelo rateio | D21: honorário é variável, vindo de rateio | Implementação, aceita pelo administrador em 30/10/2026 |
| 70 | Modelo 1.0: `status` previsto, pago, atrasado, cancelado | Acrescentado "pagamento informado", que aguarda a aprovação do administrador | Núcleo D-114 | Implementação, aceita pelo administrador em 30/10/2026 |
| 71 | Arredondamento do rateio não definido | Cada parte arredondada para baixo; a sobra vai para o beneficiário com a menor porcentagem (no empate, o primeiro da regra) | Decisão do administrador | D52, administrador, 30/10/2026 |
| 72 | Quem cria regras, escolhe a regra, aprova pagamento, paga e libera bloqueio | Administrador, Advogado Principal e Financeiro | Decisão do administrador | D51, administrador, 30/10/2026 |
| 73 | D22: honorários bloqueados ficam retidos | Retidos só os honorários não pagos do processo ou caso com atraso, anteriores e posteriores ao atraso; os demais seguem normais | Decisão do administrador | D46, administrador, 30/10/2026 |
| 74 | D20: verificação de atraso | Todo dia às 7h (Brasília). Uma pendência por usuário e tarefa/prazo; a liberação é manual e vai para a auditoria | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 75 | Agendador | Serviço `scheduler` criado no EasyPanel (dev), com `php artisan schedule:work` e `CONTAINER_ROLE=scheduler`. Criar também na produção | Infraestrutura | Feito no dev, 30/10/2026 |

## Fluxos e sugestões (E6)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 76 | Revisão 1.1: ação de fluxo `criar_prazo` | Ação `sugerir_prazo`: gera sugestão; o prazo nasce só na confirmação humana | D15: "IA sugere, workflow gera, humano confirma"; núcleo D-10: o cálculo final é do advogado | D47 |
| 77 | Revisão 1.1: `sugestao_ia` com status pendente, aceita, rejeitada | Acrescentada "aceita com ajustes" (editada) e o vínculo com o que nasceu da sugestão | Núcleo D-106: confirma, edita ou descarta | D47 |
| 78 | Revisão 1.1: sem registro das execuções | Tabela `workflow_execucoes` com contexto, resultado e erro | D10: determinístico e auditável | D47 |
| 79 | Condição do fluxo em JSON, sem formato definido | Pares "campo do evento = valor" (ou lista de valores); todas precisam bater | Simples e previsível; formatos mais ricos entram com a tela | Implementação, aceita pelo administrador em 30/10/2026 |
| 80 | A tarefa "Inicial" (núcleo D-87) poderia ser um fluxo | Continua fixa no código (D44) | Regra obrigatória, que não deve poder ser desligada | Implementação, aceita pelo administrador em 30/10/2026 |

## Suporte (E7)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 81 | Contexto 6: `registros_acesso`, sem campos definidos | Quem abriu caso ou processo privado, por equipe ou em segredo de justiça, ou e-mail de outro usuário: usuário, registro, motivo, IP e data. Imutável. Cada acesso também vai para a auditoria | Núcleo D-66, D-67; D26 | Implementação, aceita pelo administrador em 30/10/2026 |
| 82 | Núcleo D-57, D-66: níveis de acesso do processo | Público (todos); privado (Administrador, Advogado Principal e responsáveis); por equipe (os mesmos e os membros da equipe). Segredo de justiça vale como privado | Modelo 1.0: segredo de justiça bloqueia quem não é responsável | Implementação, aceita pelo administrador em 30/10/2026 |
| 83 | D28 e núcleo D-32: e-mail por alias | Caixas, endereços (aliases) com dono, e-mails com direção, conversa (Message-ID/In-Reply-To) e lixeira (exclusão lógica). Senha da caixa criptografada. A sincronização IMAP entra na Fase 4 | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 84 | D27: mensagens internas vinculáveis a processo | Tabelas `mensagens_internas` e `mensagem_destinatario`, fora da lista do bloco E | Impacto descrito em `decisoes-complementares.md` | Implementação, aceita pelo administrador em 30/10/2026 |
| 85 | Núcleo D-31: marcação individual de processo importante | Tabela `processo_importante` | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 86 | `integracoes_coleta` e `processos_monitorados` | Configuração dos coletores e fila de consulta por processo; a execução entra na Fase 4. Credenciais ficam no .env | — | Implementação, aceita pelo administrador em 30/10/2026 |
| 87 | Tarefa E7: `caso_linha_tempo` | Já criada na E2 (D40) | — | Implementado na E2 |

## Constraints e aceite do bloco E (E8)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 88 | E8: índices nos campos de busca normalizados | Todas as colunas `*_busca` têm índice; um teste confere todas as tabelas | — | Implementado |
| 89 | E8: testes de CNJ único, idempotency_key único, soma do rateio = 100 e responsável do prazo obrigatório | Em `tests/Feature/RestricoesDoBancoTest.php`, que também confere a convenção do CLAUDE.md (id, timestamps e campos de exclusão) em todas as tabelas, com a lista de exceções: tabelas do framework, de vínculo e registros imutáveis | — | Implementado |
| 90 | E8: `migrate:fresh --seed` sem erro | Rodado em 30/10/2026 no MySQL do servidor, num banco temporário (apagado em seguida), duas vezes seguidas, sem erro. O banco do dev não foi tocado | Os testes automáticos usam SQLite | Aceito |

## Topbar (D2)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 91 | Tarefa D2: busca global e casca do cronômetro | Busca completa e cronômetro que mostra e para o registro ativo; acrescentados tamanho da fonte, botão "+" e sino de notificações | Pedido do administrador | D49 |
| 92 | Botão "+": novo evento | Leva à página "em construção". A tabela de eventos da Agenda ainda não existe (ver item 63) | — | Pendente para a Fase 3 |
| 93 | Resultados da busca | Cada resultado leva à página do módulo ("em construção"); as fichas de contato, processo, caso e tarefa entram na Fase 3 | — | Pendente para a Fase 3 |
