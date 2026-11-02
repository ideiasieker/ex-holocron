# Modelo de Dados — Núcleo Processual (Holocron)

Revisão 1.1 · 29/10/2026 · Complementa a versão 1.0 de 28/10/2026. Esta revisão lista as alterações. Onde não há menção, vale a versão 1.0.

# 1. Alterações de convenção

| Item | Versão 1.0 | Revisão 1.1 | Decisão |
| --- | --- | --- | --- |
| Chave primária | uuid em todas as entidades | bigint AUTO_INCREMENT em id, com codigo_publico uuid nas entidades expostas a URL, integrações e coletores | D01 |
| Armazenamento | Não definido | OneDrive como única fonte | D02 |
| Tarefa.status | pendente, em_andamento, concluida, cancelada | pendente, em_andamento, feita, concluida, cancelada | D06 |
| Prazo: histórico | prazo_versao | prazo_historico | D08 |

# 2. Processo

numero_cnj: string(20), único, normalizado. Obrigatório (D09).

regra_rateio_id: FK regra_rateio, NULLABLE até a seleção do administrador. Herdada do caso quando o processo vem de um caso (D17, D18).

Demais campos da versão 1.0 permanecem.

# 3. Caso (nova entidade de referência)

| Campo | Tipo | Restrição | Observação |
| --- | --- | --- | --- |
| id | bigint | PK |  |
| codigo_publico | uuid | UNIQUE, NOT NULL |  |
| cliente_id | FK cliente | NOT NULL |  |
| processo_id | FK processo | NULLABLE | Preenchido quando o caso vira processo |
| regra_rateio_id | FK regra_rateio | NULLABLE até seleção | D17, D18 |
| situacao | enum | NOT NULL | Atendimento inicial, em análise, convertido, arquivado |

# 4. Rateio

| Entidade | Campos principais | Observação |
| --- | --- | --- |
| regra_rateio | id, nome, escopo (caso, processo, area, global), vigencia_inicio, vigencia_fim, ativo | Escopo sem cliente e usuário (D12) |
| regra_rateio_itens | id, regra_rateio_id, beneficiario_tipo (usuario, contato), beneficiario_id, percentual, papel | Beneficiário é usuário ou contato (D11). Soma dos percentuais = 100 |
| lancamento_rateio | id, lancamento_id, regra_rateio_id, beneficiario_tipo, beneficiario_id, percentual_aplicado, valor_aplicado, situacao (previsto, retido, liberado, pago), congelado_em | Snapshot imutável. Situação retido vem do bloqueio (D20, D22) |

Bloqueio: lançamentos sem regra_rateio_id não são liberados para pagamento (D19).

# 5. Bloqueio de honorários (nova)

| Entidade | Campos principais | Observação |
| --- | --- | --- |
| bloqueio_honorario | id, usuario_id, motivo (tarefa_atrasada, prazo_atrasado), referencia_tipo, referencia_id, processo_id, criado_em, liberado_em, liberado_por | Um registro por pendência. Usuário fica bloqueado enquanto houver pendência ativa (D20) |
| valores_retidos | id, lancamento_rateio_id, usuario_id, valor, processos_ids (json), pago_em | Acumula os honorários bloqueados e paga na liberação (D22) |

Notificações: retenção ao usuário com valor e processos (D23); liberação ao administrador com valor a pagar (D24). Salário não entra nesta regra (D21).

# 6. Auditoria

log_auditoria.acao: criar, editar, excluir, visualizar_sigiloso, exportar, login, logout, tentativa_falha, aprovar, liberar_bloqueio (D14).

Banco de auditoria: MySQL remoto compartilhado, escrita via fila.

# 7. Workflow de tarefas (nova)

| Entidade | Campos principais | Observação |
| --- | --- | --- |
| workflow_regra | id, nome, gatilho (evento), condicao (json), ativo | Regras configuráveis (D10) |
| workflow_acao | id, workflow_regra_id, tipo (criar_tarefa, criar_prazo, notificar), parametros (json), ordem | Executadas pelo worker de fila |
| sugestao_ia | id, referencia_tipo, referencia_id, conteudo, status (pendente, aceita, rejeitada), revisado_por | IA sugere, humano confirma (D15). Nunca cria prazo sozinha |

# 8. Pendências do modelo

Índices: detalhar índices de busca normalizada (sem acento) em campos pesquisáveis.

Feriados e cálculo de prazo: manter como definido na versão 1.0.

Confirmar o nome da entidade de notificação, se ela for separada das notificações de tela.

