# Holocron — Registro de Decisões

Projeto Holocron (Djuric Advocacia) · Versão 7 · Atualizado em 29/10/2026 · Referência: Especificação Funcional Consolidada v0.1

# 1. Decisões tomadas

| # | Tema | Decisão | Motivo / observação |
| --- | --- | --- | --- |
| D01 | Chave primária | bigint AUTO_INCREMENT interno + codigo_publico (uuid) para URLs, integrações e coletores | Desempenho do InnoDB; não revela volume |
| D02 | Armazenamento de arquivos | OneDrive apenas, sem disco local como fonte | Única fonte de verdade |
| D03 | Cobrança (Mercado Pago) | Entra na 0.1 | Pilar financeiro completo |
| D04 | Assinatura digital | Próxima fase | Provedor externo depois |
| D05 | CRM comercial | Entra na oferta do produto | Nenhum concorrente pesquisado tem |
| D06 | Estados da tarefa | pendente, em_andamento, feita, concluida, cancelada | em_andamento sustenta o Kanban |
| D07 | Tabelas de rateio | regras_rateio, regras_rateio_itens, lancamento_rateio (snapshot imutável) | Configuração separada do resultado congelado |
| D08 | Histórico de prazo | prazo_historico | Nome do contexto |
| D09 | Processo e CNJ | Todo processo com número e cadastro CNJ; partes PJ por CNPJ | Correção da especificação |
| D10 | Tarefas automáticas | Workflow configurável (regras no banco, worker de fila). Entra na 0.1 | Determinístico e auditável |
| D11 | Beneficiários de rateio | Usuário do sistema ou quem fez a indicação (contato externo) | Beneficiário é usuário ou contato |
| D12 | Escopo do rateio | Caso, processo, área ou global | Escopos cliente e usuário saem |
| D13 | Regras de rateio | Criadas e editadas no sistema, inclusive regras específicas de um caso | Sem alteração de código |
| D14 | Auditoria | Login, logout, falhas e aprovações; MySQL remoto compartilhado | Alinhado com a especificação |
| D15 | Sugestão por IA | IA sugere, workflow gera, humano confirma | IA nunca cria prazo sozinha |
| D16 | Rateio 50/30/20 criminal | Exceção de rateio é regra por área | Regra por área |
| D17 | Seleção da regra de rateio | Campo de regra no caso e no processo, escolhido pelo administrador, com notificação ao criar | Substitui precedência automática |
| D18 | Regra do caso e do processo | Mesma regra. Ao virar processo, o caso herda a regra. Processo que nasce direto recebe seleção do administrador | Um único campo de regra por vínculo |
| D19 | Bloqueio sem regra | Pagamentos e rateios bloqueados até a seleção da regra | Nenhum pagamento sem regra |
| D20 | Bloqueio por inadimplência | Tarefa ou prazo em atraso gera notificação ao administrador e bloqueia honorários do usuário até liberação | Pressão operacional sobre o responsável |
| D21 | Salário e honorário | Salário é fixo. Honorário é variável, vindo de rateio. O bloqueio vale só para honorários | Confirmado (C07) |
| D22 | Valores retidos | Honorários bloqueados são acumulados e pagos na liberação, com registro de cada valor | Não se perde honorário |
| D23 | Notificação de retenção ao usuário | Usuário recebe aviso com o valor retido e os números dos processos em atraso | Transparência ao usuário |
| D24 | Aviso de liberação ao administrador | Sem pendências, o administrador recebe o valor de honorários em atraso para pagamento | Fechamento do ciclo de pagamento |
| D25 | Painel do administrador | Administrador vê, por usuário, o total devido em honorários e a situação de bloqueio | Visão centralizada de pagamentos |

# 2. Pontos a confirmar

Nenhum. Todos os pontos levantados até aqui foram respondidos.

# 3. Ações de atualização

Atualizar o contexto.docx com D01 a D25.

Modelo de dados: situação de bloqueio do usuário com motivo, data e processos envolvidos (D20); tabela de valores retidos com vínculo ao lançamento (D22); campos de notificação (D23, D24).

Modelar a liberação manual de bloqueio com registro de auditoria (D14).

Corrigir na especificação o item de Processos (CNJ) e remover a precedência automática do rateio (D17).

