# Holocron — Contexto do Produto

Documento de contexto para desenvolvimento. Versão 0.2 (atualizado em 29/10/2026). Substitui a versão 0.1.

Este arquivo descreve o que o Holocron é, as decisões tomadas e o que deve ser construído. Não contém configuração de servidor nem infraestrutura, que ficam em documento próprio.

# 1. Resumo executivo

Holocron é um ERP + CRM de gestão completa para escritório de advocacia. Cobre o ciclo inteiro do escritório em um único sistema: atendimento, casos, processos, prazos, audiências, documentos, financeiro com rateio, relatórios e comunicação.

Primeiro cliente: Djuric Advocacia. A instalação da Djuric é a instalação de referência.

Princípio de construção da 0.1: entregar de forma simples e funcional todas as páginas de itens do menu. Ajustes finos de UX, UI e estética vêm depois.

Arquitetura de entrega: single-tenant por instalação. Um repositório GitHub, N instalações independentes, cada uma com seu .env, banco, domínio e identidade visual.

# 2. Stack

| Camada | Definição |
| --- | --- |
| Backend | Laravel 11+, PHP 8.3 |
| Frontend | Blade + Tailwind CSS + Alpine.js |
| Banco principal | MySQL (driver mysql) |
| Banco de auditoria | MySQL remoto compartilhado, separado do principal |
| WebSocket | Laravel Reverb |
| Fila | Driver database com worker dedicado |
| Armazenamento de arquivos | OneDrive via Microsoft Graph, sem disco local como fonte (D02) |
| Repositório | GitHub privado |
| Ambiente de desenvolvimento | VPS como ambiente principal |

Decisões de stack: MySQL, não PostgreSQL nem SQLite. Laragon descartado. Estrutura padrão Laravel 11+, sem padrão próprio.

# 3. Decisões registradas

Estas decisões estão fechadas. Não reabrir sem motivo novo. Cada nova decisão recebe número sequencial.

# 3.1 Modelo de dados e convenções

Chave primária: bigint AUTO_INCREMENT interno, com codigo_publico (uuid) para URLs, integrações e coletores externos (D01).

IDs nunca são reaproveitados.

Tabela nativa users do Laravel.

Tabelas em português, snake_case, plural. Models em português, PascalCase, singular.

Toda entidade carrega: id, timestamps, deleted_at, excluido_por, excluido_em, motivo_exclusao.

Busca ignora acentos.

Auditoria obrigatória em criação, alteração e exclusão, além de login, logout, tentativas falhas e aprovações (D14).

$fillable explícito em todo model. Nunca $guarded = [].

# 3.2 Comportamento da interface

Toda ação recarrega a página. Sem SPA.

Menu abre e fecha sem reload (Alpine.js).

Cronômetro de timesheet fixo na topbar.

Mensagens com duas abas: Internas e Webmail.

# 3.3 Módulos e assinatura

Cobrança com Mercado Pago entra na 0.1 (D03).

Assinatura digital fica para uma próxima fase (D04).

CRM comercial (pipeline e propostas) entra na oferta do produto (D05).

Tarefas automáticas são geradas por workflow configurável, com regras no banco e execução por worker de fila. Entram na 0.1 (D10).

Sugestão por IA coexiste com o workflow: a IA sugere, o workflow gera, um humano confirma. A IA nunca cria prazo sozinha (D15).

# 3.4 Versão

Versão 0.1 fixa até aprovação final da estrutura. Esta revisão (0.2) é de documentação, sem mudança de escopo de versão.

# 3.5 Usuário administrador inicial

| Campo | Valor |
| --- | --- |
| Nome | Tomas |
| E-mail | tomas@holocron.test |
| Perfil | administrador |
| Situação | ativo |

# 4. Identidade visual

Paleta, layout e logo permanecem como definidos na versão 0.1. Regra central: #A8A254 puro nunca é cor de texto; onde o oliva precisa ser lido, usar #8A8444 ou #6F6A32. Sidebar preta sólida (#000000), fixa, nunca varia.

Duas identidades: logomarca Holocron (sistema interno) e logomarca Djuric Advocacia (documentos de cliente), preservada como ativo fechado.

# 5. Módulos e menu

O menu tem 37 itens em 7 grupos. Grupos abertos mostram os subitens por padrão; fechados mostram só a linha do grupo.

| Grupo | Estado | Itens |
| --- | --- | --- |
| Área de Trabalho | Aberto | Agenda, Contatos, Mensagens, Tarefas, Notificações |
| Documentos | Fechado | Arquivos, Contratos, Procurações, Modelos, Criador de Peças, Jurisprudência, Inteligência Artificial |
| Jurídico | Aberto | Atendimento, Casos, Clientes, Processos, Publicações |
| Prazos e Audiências | Item único | Prazos e audiências vinculados aos cadastros |
| Financeiro | Fechado | Livro Caixa, Honorários, Lançamentos |
| Relatórios | Fechado, coluna secundária | Área, Audiências, Advogado, Cliente, Estagiário, Indicação, Honorários, Impostos, Tarefas, Atendimentos |
| Configurações | Fechado, coluna secundária | Usuários, Permissões, Sistema, Integrações, WhatsApp Business, Fluxos de tarefas, Aparência |

# 6. Entidades centrais

| Entidade | Papel |
| --- | --- |
| users | Usuários do sistema (tabela nativa Laravel) |
| Cliente | Pessoa física ou jurídica atendida |
| Caso | Demanda aberta no atendimento; pode ou não virar processo. Tem regra de rateio (D17, D18) |
| Processo | Processo judicial ou administrativo com número CNJ. Herda a regra de rateio do caso ou recebe seleção do administrador (D09, D18) |
| Publicação | Fato bruto coletado de fonte externa, vinculada a processo quando possível |
| Prazo | Registro único, responsável único, com histórico de versões |
| Audiência | Vinculada a processo ou caso |
| Tarefa | Estados: pendente, em_andamento, feita, concluida, cancelada (D06) |
| Documento | Arquivo, contrato, procuração ou modelo, armazenado no OneDrive |
| Lançamento | Fato financeiro. O rateio aplicado é congelado em lancamento_rateio |

Entidades de apoio: registros_acesso, solicitacoes_exclusao, prazo_historico (D08), caso_linha_tempo, timesheets, caixas_email, enderecos_email, caixa_usuario, emails_sincronizados, processos_monitorados, lancamentos, regras_rateio, regras_rateio_itens, lancamento_rateio, valores_retidos.

# 7. Regras de negócio

# 7.1 Perfis e permissões

Seis papéis: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro, Atendimento.

Três eixos de permissão: módulo, ação e registro.

Módulos em regime aberto: Agenda, Contatos, Tarefas, Contratos, Procurações, Modelos, Atendimento, Casos, Clientes, Processos, Publicações, Prazos e Audiências, Busca Processual, Timesheet.

Módulos em regime restrito: Financeiro, Documentos, Relatórios, Configurações, Auditoria, Backup.

# 7.2 Rateio

Beneficiário de rateio é usuário do sistema ou contato externo, como quem fez a indicação (D11).

Escopos de aplicação: caso, processo, área ou global (D12). Escopos cliente e usuário não existem.

Regras são criadas e editadas no sistema, inclusive regras específicas de um caso (D13). A regra de exceção criminal de 50/30/20 é regra por área (D16).

Caso e processo usam a mesma regra. Ao virar processo, o caso herda a regra. Processo que nasce direto recebe seleção do administrador (D18).

A regra é selecionada pelo administrador em campo próprio. Ao criar caso ou processo, o administrador recebe notificação. Não há precedência automática entre escopos (D17).

Pagamentos e rateios ficam bloqueados até a seleção da regra (D19).

O rateio é congelado no lançamento: lancamento_rateio guarda o resultado com a regra que o gerou. Mudança de regra só afeta lançamentos futuros.

# 7.3 Bloqueio de honorários por inadimplência

Tarefa ou prazo em atraso do usuário gera notificação ao administrador e bloqueia os honorários dele até liberação manual (D20).

O bloqueio vale somente para honorários. Salário é fixo e não é afetado (D21).

Honorários bloqueados são acumulados e pagos na liberação, com registro de cada valor (D22).

O usuário recebe notificação com o valor retido e os números dos processos em atraso (D23).

Quando o usuário não tem mais pendências, o administrador recebe o valor de honorários em atraso para pagamento (D24).

O administrador tem um painel com o total devido por usuário e a situação de bloqueio (D25).

A liberação é manual e fica registrada na auditoria.

# 7.4 Exclusão

Soft delete em tudo. Hard delete apenas com aprovação do administrador, via solicitacoes_exclusao. Restauração apenas pelo administrador, com o mesmo ID e vínculos intactos. IDs nunca são reaproveitados.

# 7.5 Tarefas e prazos

Tarefas: pendente → em_andamento → feita → concluida, e cancelada como evento de negócio distinto da exclusão (D06).

"Marcar como feito" é do designado. "Concluir definitivamente" é de Administrador e Advogado Principal.

Reabrir tarefa feita é de qualquer envolvido; reabrir tarefa concluída é só de Administrador e Advogado Principal.

Tarefas automáticas são geradas por workflow regrado (D10).

Prazo é registro único, com responsável único. Qualquer usuário pode sugerir alteração com motivo obrigatório; aprovação é de Administrador ou Advogado Principal. Contagem sempre pela última versão.

# 7.6 Processos e identificação

Todo processo tem número e cadastro CNJ, de 20 dígitos, armazenado normalizado e único (D09). Partes pessoas jurídicas são identificadas por CNPJ.

# 7.7 Timesheet

Cada usuário lança apenas as próprias horas, sempre vinculadas a tarefa ou atividade, com referência a processo ou caso. Um cronômetro ativo por usuário; fechar a aba não perde tempo.

# 7.8 Armazenamento e arquivos

Arquivos ficam no OneDrive via Microsoft Graph, sem cópias locais como fonte (D02). Nenhum usuário exclui arquivos pelo sistema; apenas sobrescreve, com histórico de versões preservado e auditoria de cada sobrescrita.

# 7.9 Auditoria

Banco separado do principal, com permissão apenas de leitura e inserção. Gravação sempre em fila, com worker dedicado. Auditoria com diff antes/depois em criação, alteração e exclusão, além de login, logout, tentativas falhas e aprovações (D14).

# 8. Fases

Fase 1 — Especificação funcional 0.1: concluída com a Especificação Funcional Consolidada e este registro de decisões.

Fase 2 — Base de código: projeto Laravel, autenticação com 2FA, layout base com paleta e sidebar, migrações das entidades da 0.1.

Fase 3 — Páginas do menu, na ordem de prioridade definida.

Fase 4 — Integrações: OneDrive, Google Calendar e Meet, DataJud, Mercado Pago, WhatsApp, Webmail.

Próxima fase (fora da 0.1): assinatura digital (D04), Portal do Cliente, IA de leitura de publicações com sugestão de prazos, provedor pago de busca processual.

Adiado: ajustes finos de UX, UI e estética; auditoria detalhada e relatórios analíticos.

# 9. Próximos passos

Atualizar o modelo de dados com estas decisões.

Validar a estrutura com a Djuric Advocacia.

Primeira entrega de código ao repositório, respeitando este documento como fonte de verdade.

# 10. Sobre este arquivo

Registro de decisões do produto. A Especificação Funcional Consolidada é o documento detalhado de telas e fluxos. Em caso de conflito, prevalece este arquivo para stack, convenções, regras de negócio e decisões de modelo.

