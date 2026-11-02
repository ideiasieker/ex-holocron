# HOLOCRON — Especificação Funcional Consolidada

Sistema de gestão para escritório de advocacia · Djuric Advocacia (instalação de referência) · Versão 0.1

# 1. Visão geral

Holocron é um ERP + CRM de gestão completa para escritório de advocacia. Cobre o ciclo inteiro do escritório em um único sistema: atendimento, casos, processos, prazos, audiências, documentos, financeiro com rateio, relatórios e comunicação. Primeiro cliente: Djuric Advocacia. Versão 0.1 — permanece 0.1 até o sistema entrar em operação com aprovação de toda a estrutura.

O produto nasceu da consolidação de três estudos de mercado prévios: Layers (controle de acesso por perfil e isolamento de dados por usuário), Agenda Edu (arquitetura de calendário/agenda, comunicação interna supervisionada, dashboard) e Sponte (gestão comercial/financeira e padrões de importação/migração de dados).

Princípio de construção da v0.1: entregar de forma simples e funcional todas as páginas de itens do menu. Ajustes finos de UX/UI e estética vêm depois.

Arquitetura de entrega: single-tenant por instalação — um repositório GitHub, N instalações independentes, cada uma com seu .env, banco, domínio e identidade visual.

# 2. Stack técnica

| Camada | Definição |
| --- | --- |
| Backend | Laravel 11+, PHP 8.3 |
| Frontend | Blade + Tailwind CSS + Alpine.js |
| Banco principal | MySQL (driver mysql) |
| Banco de auditoria | MySQL remoto, separado do principal |
| WebSocket | Laravel Reverb |
| Fila | driver database com worker dedicado |
| Storage | disco local, arquivos fora de public/ |
| Repositório | GitHub privado |
| Ambiente de desenvolvimento | VPS como ambiente principal |


Decisões fechadas: MySQL como banco principal e de auditoria; estrutura padrão Laravel 11+ sem padrão próprio; um arquivo de contexto curto na raiz do repositório mais um .md por assunto.

# 3. Convenções de código e dados

Tabela nativa users do Laravel, não tabela customizada.

Tabelas em português, snake_case, plural (clientes, lancamentos). Models em português, PascalCase, singular (Cliente, Lancamento).

Toda entidade carrega: id, timestamps, deleted_at, excluido_por, excluido_em, motivo_exclusao.

IDs nunca reaproveitados (AUTO_INCREMENT bigint).

Busca ignora acentos. Auditoria obrigatória em toda criação, alteração e exclusão.

$fillable explícito em todo model; nunca $guarded = [].

Comportamento de interface: toda ação recarrega a página (sem SPA, sem navegação parcial por JavaScript). Menu abre/fecha sem reload com Alpine.js. Cronômetro de timesheet fixo na topbar. Item Mensagens dividido em duas abas: Internas e Webmail.

Usuário administrador inicial: Nome Tomas; E-mail tomas@holocron.test; Perfil administrador; Situação ativo.

# 4. Identidade visual

# 4.1 Paleta

| Token | Hex | Uso |
| --- | --- | --- |
| areia | #E5E5DF | fundo secundário |
| areia-clara | #F2F2EE | fundo de página |
| superficie | #FFFFFF | cards e painéis |
| borda | #E8E8E2 | fio hairline e contorno de input |
| texto | #595956 | corpo de texto |
| texto-secundario | #818C8B | labels e subtítulos |
| texto-suave | #A5A5A0 | placeholder e meta |
| titulo | #000000 | títulos e números grandes |
| acento | #A8A254 | apenas preenchimento (pill, badge, ponto, destaque de gráfico) |
| acento-texto | #8A8444 | oliva legível em texto pequeno |
| acento-forte | #6F6A32 | link e texto oliva sobre branco |
| acento-suave | #EFEEE3 | linha ativa e seleção |
| sidebar | #000000 | fixo, nunca varia |


Regra central: #A8A254 puro nunca é cor de texto; onde o oliva precisa ser lido, entra #8A8444 ou #6F6A32.

# 4.2 Layout

Sidebar preta sólida (#000000), fixa, nunca varia.

Sem linhas divisórias, sem bordas duras, sem grade visível, sombras suaves.

Base tipográfica 16px no conteúdo e 15px na navegação. Tipografia sans-serif geométrica humanista.

Cards com raio 14px; pills do menu com raio 9px.

Estado inicial do menu: aproximadamente 14 a 18 linhas visíveis, sem rolagem em telas a partir de 768px de altura útil.

# 4.3 Logo

Cubo isométrico metálico com interior âmbar-dourado, fragmentos geométricos flutuantes, wordmark Holocron e a linha DJURIC ADVOCACIA. PNG usado sem qualquer alteração; fundo preto fundido com a sidebar. Duas identidades distintas: logomarca Holocron (sistema interno) e logomarca Djuric Advocacia (documentos de cliente — recibos de honorários, contratos), preservada como ativo fechado.

# 5. Módulos e menu

O menu tem 37 itens distribuídos em 7 grupos. Grupos abertos mostram subitens por padrão; fechados mostram apenas a linha do grupo.

Área de Trabalho — aberto, 5 itens: Agenda (todas as tarefas, eventos, audiências e prazos); Contatos (qualquer pessoa ou empresa com relacionamento com o escritório); Mensagens (Internas e Webmail); Tarefas; Notificações (alertas de movimentações processuais e de processos marcados como importantes).

Documentos — fechado, 7 itens: Arquivos, Contratos, Procurações, Modelos, Criador de Peças, Jurisprudência, Inteligência Artificial.

Jurídico — aberto, 5 itens: Atendimento (porta de entrada); Casos (ativados após o atendimento inicial, podem virar processos ou medidas administrativas e extrajudiciais); Clientes (apenas clientes cadastrados); Processos (todo processo com número e cadastro no CNPJ); Publicações.

Prazos e Audiências — item único, sem filhos: apenas os dados de prazos e audiências referentes aos cadastros.

Financeiro — fechado, 3 itens: Livro Caixa, Honorários, Lançamentos.

Relatórios — fechado, 10 itens, abre em coluna secundária: Área, Audiências, Advogado, Cliente, Estagiário, Indicação, Honorários, Impostos, Tarefas, Atendimentos.

Configurações — fechado, 7 grupos, abre em coluna secundária: Usuários; Permissões; Sistema; Integrações (OneDrive, Conta Google, Inteligência Artificial); WhatsApp Business (Atendentes, Tratamentos, Respostas); Fluxos de tarefas (Atendimento, Financeiro, Jurídico, Cliente); Aparência (temas, logo, identidade).

# 6. Entidades centrais

| Entidade | Papel |
| --- | --- |
| users | usuários, tabela nativa Laravel |
| Cliente | PF ou PJ atendida |
| Caso | demanda aberta no atendimento, pode ou não virar processo |
| Processo | processo judicial com número CNJ |
| Publicação | vinculada a processo |
| Prazo | registro único com histórico de alterações |
| Audiência | vinculada a processo ou caso |
| Tarefa | atividade com três estados e cadeia de sequência |
| Documento | arquivo, contrato, procuração ou modelo |
| Lançamento | fato financeiro com rateio congelado |


Entidades de apoio: registros_acesso, solicitacoes_exclusao, prazo_historico, caso_linha_tempo, timesheets, caixas_email, enderecos_email, caixa_usuario, emails_sincronizados, processos_monitorados, lancamentos, regras_rateio, lancamento_rateio.

# 7. Regras de negócio

# 7.1 Perfis e permissões

Seis papéis: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro, Atendimento. Três eixos de permissão: módulo (pode entrar?), ação (pode criar/editar/excluir?) e registro (pode ver este registro específico?).

Módulos em regime aberto (todos veem tudo): Agenda, Contatos, Tarefas, Contratos, Procurações, Modelos, Atendimento, Casos, Clientes, Processos, Publicações, Prazos e Audiências, Busca Processual, Timesheet.

Módulos em regime restrito: Financeiro, Documentos, Relatórios, Configurações, Auditoria, Backup.

# 7.2 Financeiro e rateio

Três entidades separadas com visibilidades distintas: lancamentos (o fato), regras_rateio (como dividir — visível só a Administrador e Advogado Principal) e lancamento_rateio (o resultado — cada beneficiário vê apenas a própria linha).

Ordem de precedência do rateio: processo > caso > cliente > usuário > área > global.

O rateio é congelado no lançamento: lancamento_rateio guarda o resultado com a regra que o gerou; mudança de regra só afeta lançamentos futuros.

# 7.3 Exclusão

Soft delete em tudo. Hard delete apenas com aprovação do administrador via solicitacoes_exclusao. Restauração apenas pelo administrador, com o mesmo ID e vínculos intactos. IDs nunca reaproveitados.

# 7.4 Tarefas e prazos

Tarefas têm três estados: pendente → feita → concluída.

"Marcar como feito" é do designado; "Concluir definitivamente" é de Administrador e Advogado Principal.

Reabrir tarefa "feita" é de qualquer envolvido; reabrir tarefa concluída é só de Administrador e Advogado Principal.

Prazo é registro único com prazo_atual mais histórico: qualquer usuário pode sugerir alteração com motivo obrigatório, aprovação é de Administrador ou Advogado Principal, contagem sempre pela última versão e nunca dupla.

# 7.5 Timesheet

Cada usuário lança apenas as próprias horas. Lançamento sempre vinculado a tarefa ou atividade, com referência a processo ou caso. Um cronômetro ativo por usuário; fechar a aba não perde tempo.

# 7.6 Auditoria

Banco separado do principal, com permissão apenas de leitura e inserção (sem update e sem delete). Gravação sempre em fila com worker dedicado. Auditoria obrigatória em: criação, alteração e exclusão com diff antes/depois, login, logout, tentativa falha e aprovações.

# 8. Regras funcionais detalhadas

# 8.1 Módulos completos

Área de Trabalho

KPIs, prazos próximos, movimentações recentes, widgets de atividades e processos, tarefas a cumprir, notificações.

Processos

Judiciais e extrajudiciais, fases configuráveis — produção, protocolado, acompanhamento.

Ficha completa com dados do processo, equipe com papéis responsável/advogado/estagiário.

Vínculos de recurso/desdobramento/apenso; andamentos sincronizados do DataJud; financeiro do processo; atividades com três estados; favoritos e monitoramento.

Tarefas

Kanban, comentários em thread, prioridade, vínculo a processo, busca por usuário e por processo.

Agenda

Exibições em lista, por dia, por semana, por mês; filtros por datas, responsáveis — Atribuição, Equipes, Pessoas —, tipo e status, etiquetas e busca textual.

Painel lateral com Atividades do escritório e Tarefas sem data.

Alertas escalonados D-15/D-7/D-3/D-1, "Vence hoje" e "Atrasado"; sincronização Google Calendar.

Atendimentos

Link do Google Meet carregado automaticamente, link da gravação vinculado.

Campo financeiro — tipo de honorários consulta/inicial/mensualidade/hora, valor, forma e condições — que alimenta a geração do contrato.

Check-list de documentos solicitados com status Solicitado/Recebido/Pendente; poderes para procuração e cláusulas do contrato.

Clientes

Ficha em 3 abas — Informações Pessoais com seletor PF/PJ, telefones e e-mails múltiplos, endereços com busca por CEP.

Informações Complementares com nascimento, profissão, estado civil, filiação, naturalidade, nacionalidade, dados bancários e chave Pix, flag contato falecido.

Documentação com CPF, RG, CTPS, PIS, título de eleitor, CNH, passaporte, certificado de reservista.

Abas adicionais: Documentos, Atendimentos, Processos e Notificações.

Documentos e Arquivos

Explorer visual por pasta de processo, upload direto ao OneDrive via Microsoft Graph sem cópias locais, versionamento, edição via Office Online, contratos e procurações salvos em .docx e PDF.

Modelos de Documentos

Área exclusiva de administradores, pasta dedicada no OneDrive configurável no sistema, modelos .docx com versionamento, editor rico com timbrado oficial e campos dinâmicos por grupos Escritório/Cliente/Processo.

Publicações DJE

Cadastro de advogados monitorados por OAB e seccional, contadores de não tratadas/tratadas/descartadas, filtros completos, tratamento vinculando ao processo e gerando prazo ou tarefa.

Financeiro

Lançamentos com forma de pagamento, caixas múltiplas cadastráveis com transferências internas, centros de custo com rateio, faturamento individual por advogado, remuneração de estagiário com extrato individual.

Extrato mensal por caixa em PDF/Excel arquivado no OneDrive; comprovantes na subpasta Financeiro do cliente.

Relatórios

Por área, audiências, advogado, cliente, estagiário, indicação, honorários, impostos, tarefas, atendimentos; exportação CSV/Excel/PDF em todos os módulos.

# 8.2 Integrações

| Integração | Uso |
| --- | --- |
| Microsoft OneDrive (Microsoft Graph) | pastas por cliente, documentos, backup externo mensal; app registrado no Entra ID com permissões delegadas Files.ReadWrite, offline_access, User.Read e endpoint OAuth /common; pasta raiz de trabalho configurável pelo administrador, com validação de acesso e troca sem perda de vínculos |
| Google Workspace | Calendar e Meet com link automático |
| API DataJud (CNJ) | busca e monitoramento de processos, com sincronização manual na ficha e varredura automática agendada |
| Mercado Pago | gateway de cobrança, Pix/cartão em link único, boleto condicional apenas com taxa zero, confirmação por webhook |
| Astrea | exportação via backup XLSX como fonte primária da migração |
| WhatsApp Web | envio manual de notificações, documentos e cobranças via wa.me |
| WhatsApp Business | API para disparos automáticos |
| E-mail | SMTP/IMAP, com e-mails recebidos exibidos no ambiente de Mensagens |


# 8.3 Estrutura de pastas no OneDrive

Estrutura em níveis:

Raiz DJURIC ADVOCACIA contendo DOCUMENTOS, FINANCEIRO, MARKETING, PLANILHAS, POLÍTICA, PROVISÓRIA, TI e PROCESSOS.

Dentro de PROCESSOS, subpastas por área identificadas por prefixo e nome: A - AUDREI, C - CAMPANHA, CR - CRIMINAL, D - DJURIC & DJURIC, DFF - DJURIC & FELIPE FERREIRA, E - Eleições, G - GAEL, N - Novos, R - ROBERTO — e a pasta Audiências de Hoje.

Dentro de cada área, a pasta do cliente no padrão prefixo + número sequencial + " - " + nome em maiúsculas (ex.: CR001 - MAURO MAX AGUSTO DOS REIS), contendo as subpastas Documentos (contrato, procuração, escaneados) e Financeiro (comprovantes).

Regras de automação:

Criação automática da pasta do cliente com controle do próximo número por prefixo sem duplicação.

Documentos por template salvos automaticamente na subpasta Documentos.

Comprovantes nomeados por data e valor (ex.: 2026-10-21 - R$ 2.500,00 - Pix.pdf) com sufixo numérico em caso de duplicidade.

Download de processo na íntegra salvo em Documentos com nome data + número CNJ.

Prospects não convertidos não geram pasta.

Migração Astrea reconhece pastas existentes e vincula por nome/numeração sem duplicar.

# 8.4 Regras de pagamento por área (exemplo: Criminal)

Padrão: Felipe 50%, Pablo 30%, Gláucia 20%.

Exceção (cliente que não divide com Pablo): Felipe 80%, Gláucia 20%, Pablo 0%.

Indicação: indicador recebe 10% do valor total pago pelo cliente, deduzido da parte do Pablo (divisão normal: Felipe 50%, Indicador 10%, Pablo 20%, Gláucia 20%) ou do Felipe (exceção: Felipe 70%, Indicador 10%, Gláucia 20%).

Calendário: dia 10 adiantamento de R$ 2.000,00 para Gláucia somente se houve faturamento no mês; dia 15 divisão da sobra (faturamento total menos os R$ 2.000 já adiantados); fechamento do mês com pagamento final.

Acerto final da Gláucia: se faturamento total > R$ 10.000,00, paga a diferença (20% do total menos R$ 2.000,00); se faturamento entre R$ 0,00 e R$ 10.000,00, paga o complemento até o mínimo (R$ 2.000,00 menos 20% do total); se não houve faturamento, R$ 0,00.

Garantia da Gláucia: mínimo mensal de R$ 2.000,00, independente dos 20%.

Fluxo por caixa: cada entrada é recebida em Conta Felipe ou Conta Escritório; cada saída sai de um dos caixas; a divisão é calculada sobre as entradas e as saídas são rastreadas separadamente por caixa e categoria.

Todas as regras são cadastráveis pelo administrador, nada hardcoded.

# 8.5 Cobranças e preço dinâmico

Cobrança sempre associada a um cliente (não existe cobrança órfã), com vínculo opcional a processo ou área.

Fluxo: emissão no sistema → gateway gera Pix/cartão → envio ao cliente por WhatsApp ou e-mail com mensagem pronta → pagamento → webhook confirma → baixa automática com registro de forma, data e valor, lançamento no caixa correto e comprovante arquivado na pasta Financeiro do cliente.

Formas permitidas ao cliente: Pix e cartão de crédito; boleto apenas com taxa zero na intermediadora, com chave de ativação configurável.

Preço dinâmico por forma e parcelamento (2x a 12x): valor recalculado incorporando a taxa do gateway, com política configurável de repasse ou absorção das taxas, e escolha pontual por cobrança.

Transparência na conciliação: valor base, forma/parcelas, total recebido e taxa retida registrados.

Cobranças vencidas geram alerta e reenvio automático, com encargos se configurado.

# 8.6 Segurança e controle de acesso

2FA obrigatório via Google Authenticator (TOTP) para todos os usuários, com QR Code no cadastro/primeiro login.

Opção "Confiar neste navegador" após o primeiro login com expiração configurável (padrão 30 dias), mantendo exigência em novos dispositivos.

Recuperação e alteração de senha exigem código do autenticador.

Administradores criam, ativam, desativam e removem usuários, e habilitam/desabilitam 2FA por usuário com política global configurável.

Cadastro de usuários idêntico ao de clientes, com as mesmas 3 abas.

Permissões de pastas: vínculos automáticos por participação na equipe do processo mais concessões manuais do administrador a qualquer pasta para qualquer funcionário cadastrado, com revogação e auditoria; clientes externos não acessam pastas do OneDrive pelo sistema.

Regra de ouro: nenhum usuário exclui arquivos pelo sistema, apenas sobrescreve, com histórico de versões preservado e auditoria de cada sobrescrita.

# 8.7 Padronização de dados

Máscaras de entrada em todos os campos aplicáveis: CPF, CNPJ, CEP com busca de endereço, telefone/WhatsApp, datas com calendário, OAB com seccional, número CNJ com validação de dígito verificador, PIS, título de eleitor, CNH, valores em Real, percentuais, parcelas e chave Pix com validação por tipo.

Normalização de nomes: pessoas físicas em Title Case em português com partículas em minúsculas e acentos preservados (TOMÁS IEKER COSTA → Tomás Ieker Costa; JOÃO DA SILVA SANTOS DE ALMEIDA → João da Silva Santos de Almeida); pessoas jurídicas em maiúsculas.

CPF/CNPJ não pode duplicar mas pode ficar em branco.

Importação do Astrea com normalização obrigatória e relatório em três grupos — Válidos (gravados automaticamente), Corrigidos (com valor original versus corrigido campo a campo) e Inconsistentes (fila de aprovação manual exclusiva do administrador, com correção campo a campo e aprovação ou rejeição justificada).

# 8.8 Busca

Regras universais para busca global da topbar, listas de todos os módulos, filtros e seletores de vinculação:

Desconsiderar acentos, caracteres especiais, maiúsculas/minúsculas e espaços extras.

Busca contínua durante a digitação a partir do segundo caractere, sem Enter, com debounce de aproximadamente 300ms e indicador de carregamento.

Filtros e ordenação mantidos durante a digitação.

Campos pesquisáveis indexados já normalizados no salvamento.

# 9. Fases

Fase 1 — Especificação funcional 0.1: consolidar Layers, Agenda Edu e Sponte em documento único; definir entidades definitivas; desenhar o fluxo de cada página do menu; priorizar o que entra na 0.1.

Fase 2 — Base de código: projeto Laravel criado, autenticação funcionando, layout base com paleta e sidebar aplicadas, migrações das entidades da 0.1.

Fase 3 — Páginas do menu: implementar cada item da seção de módulos na ordem de prioridade definida na Fase 1.

Fase 4 — Integrações: integrações de Configurações, Webmail, busca processual, WhatsApp Business e fluxos de tarefas.

Adiado para depois da 0.1: ajustes finos de UX, UI e estética; auditoria detalhada e relatórios analíticos; Portal do Cliente; provedor pago de busca processual.

Nota de contexto: Portal do Cliente (acesso do cliente ao acompanhamento de processo e solicitação de atendimento com aprovação do advogado) e IA de leitura de publicações com sugestão de prazos estão registrados como escopo de fase posterior.

# 10. Próximos passos

Fechar o documento de especificação funcional da v0.1 consolidando os três estudos.

Definir as entidades definitivas.

Desenhar o fluxo de cada página do menu.

Priorizar o que entra na 0.1.

Primeira entrega de código ao repositório.

# 11. Sobre este documento

Registro consolidado de decisões do produto, compilado a partir dos arquivos de contexto e de gestão do projeto. Não substitui a especificação funcional detalhada, que é documento separado.

