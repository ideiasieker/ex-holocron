# Modelo de Dados — Núcleo Processual (Holocron)

Especificação técnica para ERP + CRM + Gestão Processual de escritório de advocacia.

Versão 1.0 · Documento de arquitetura de dados · 28 de outubro de 2026

> Esta versão é complementada pela revisão 1.1 (`docs/modelo-dados-revisao-1.1.docx`). Onde houver conflito, a revisão 1.1 prevalece.

## 1. Apresentação e objetivo

Este documento especifica o modelo de dados do núcleo processual do Holocron, sistema integrado de ERP, CRM e gestão processual para escritório de advocacia. O escopo cobre os cinco domínios que sustentam a operação: processo e partes, publicação e prazo, tarefa/audiência/contato, financeiro com rateio, e auditoria/integração. O objetivo é fixar as decisões estruturais antes da codificação, uma vez que alterações posteriores nessas entidades exigem migração de dados históricos e retrabalho de integrações.

### 1.1 Premissas confirmadas

- Cada prazo possui um único responsável: o campo `responsavel_id` é obrigatório (NOT NULL) na entidade prazo.
- Publicação pode chegar sem processo vinculado: o campo `processo_id` é opcional (NULLABLE) na entidade publicacao, com o campo `status_vinculo` controlando a associação posterior.

### 1.2 Princípios de modelagem

- Fato bruto e interpretação são entidades distintas. A publicação é fato coletado de uma fonte externa; o prazo é interpretação calculada. Nunca ocupam a mesma tabela.
- Recálculo não sobrescreve. Toda alteração de prazo gera nova versão, preservando o histórico para auditoria.
- Resultado financeiro é congelado. O rateio aplicado a um lançamento é armazenado como snapshot imutável no momento do registro.
- Toda entidade relevante possui log de auditoria desde a primeira versão do sistema.
- Integrações são desacopladas do produto. Coletores persistem fatos brutos; a interpretação ocorre em camada própria.

## 2. Domínio 1 — Processo e Partes

Este domínio concentra o cadastro processual, que é a entidade central do sistema. Praticamente todos os demais registros (publicações, prazos, tarefas, audiências, lançamentos financeiros) referenciam o processo direta ou indiretamente.

### 2.1 Entidade: processo

Propósito: unidade central do sistema; tudo orbita o processo.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| numero_cnj | string(20) | UNIQUE, NOT NULL | Número normalizado sem máscara. Máscara aplicada apenas na exibição. Índice único. |
| tribunal | string | NOT NULL | Sigla do tribunal, ex.: TJRJ, TRE-RJ. |
| orgao_julgador | string | — | Vara, cartório ou órgão julgador. |
| instancia | enum | NOT NULL | Valores: 1grau, 2grau, superior, administrativo. |
| classe_id | FK → classe_processual | NOT NULL | Classe processual. |
| assunto | string | — | Assunto principal. |
| valor_causa | decimal(15,2) | — | Valor da causa. |
| situacao | enum | NOT NULL | Valores: ativo, suspenso, arquivado, encerrado. |
| segredo_justica | boolean | NOT NULL, default false | CRÍTICO: quando verdadeiro, bloqueia exibição a usuários não responsáveis e limita o que o coletor persiste. |
| data_distribuicao | date | — | Data de distribuição. |
| area_id | FK → area | NOT NULL | Área do direito: cível, trabalhista, eleitoral etc. |
| criado_em | timestamp | NOT NULL | Auditoria de registro. |
| atualizado_em | timestamp | NOT NULL | Auditoria de atualização. |

### 2.2 Entidade: classe_processual

Propósito: catálogo de classes judiciais e administrativas, alinhado à tabela unificada do CNJ.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| nome | string | NOT NULL |
| codigo_cnj | string | NOT NULL |
| tipo | enum (judicial, administrativa) | NOT NULL |

### 2.3 Entidade: parte

Propósito: pessoa física ou jurídica que participa de processos.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| tipo_pessoa | enum (PF, PJ) | NOT NULL | Tipo de pessoa. |
| nome_razao_social | string | NOT NULL | Nome ou razão social. |
| cpf_cnpj | string | UNIQUE quando presente | Armazenar apenas dígitos. |
| email | string | — | E-mail de contato. |
| telefone | string | — | Telefone de contato. |

### 2.4 Entidade: processo_parte

Propósito: relação N:N entre processo e parte, qualificada por polo e participação.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| processo_id | FK processo | NOT NULL | Processo da relação. |
| parte_id | FK parte | NOT NULL | Parte da relação. |
| polo | enum (ativo, passivo, terceiro) | NOT NULL | Polo de atuação. |
| tipo_participacao | string | — | Qualificação da participação. |
| principal | boolean | default false | Indica parte principal. |

Restrição: UNIQUE(processo_id, parte_id, polo).

### 2.5 Entidade: advogado_vinculado

Propósito: advogados que atuam no processo, sejam do escritório ou da parte contrária.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| processo_id | FK processo | NOT NULL | Processo vinculado. |
| usuario_id | FK users | nullable | Advogado próprio do escritório. |
| nome_externo | string | nullable | Nome do advogado externo. |
| oab_numero | string | nullable | Número da OAB. |
| oab_uf | string | nullable | Unidade federativa da OAB. |
| lado | enum (nosso, contrario) | NOT NULL | Lado que o advogado representa. |

Restrição: usuario_id e o conjunto (nome_externo + oab_numero + oab_uf) são mutuamente exclusivos; exatamente um dos dois deve estar preenchido.

## 3. Domínio 2 — Publicação e Prazo (Núcleo Crítico)

Este é o coração operacional do sistema e a área onde erros de modelagem geram maior impacto. Prazo perdido em escritório de advocacia é falha grave, com consequências processuais e patrimoniais. Por isso o modelo separa rigorosamente o fato coletado da interpretação calculada.

### 3.1 Regra central

A publicação é o fato bruto coletado de uma fonte externa. O prazo é a interpretação calculada a partir desse fato. São entidades distintas, com ciclos de vida próprios. Fundi-las em uma única tabela elimina a possibilidade de auditar recálculos e de tratar republicações.

### 3.2 Entidade: publicacao

Propósito: fato bruto coletado de fonte externa — nunca interpretado como prazo.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| fonte | enum | NOT NULL | Valores: DJEN, DATAJUD, MURAL_TSE, CONSULTA_PJE, MANUAL. |
| id_externo | string | — | Identificador do registro na fonte de origem. |
| hash_conteudo | string (sha256) | NOT NULL | Chave de deduplicação entre fontes. |
| tribunal | string | NOT NULL | Sigla do tribunal. |
| numero_processo_bruto | string | — | Número como recebido da fonte, sem normalização. |
| processo_id | FK processo | NULLABLE | Pode chegar sem processo e ser vinculada posteriormente. |
| orgao | string | — | Órgão que expediu o ato. |
| tipo_ato | string | — | Tipo do ato publicado. |
| data_disponibilizacao | date | — | Data de disponibilização no sistema. |
| data_publicacao | date | — | Data de publicação efetiva. |
| conteudo | text | — | Texto integral da publicação. |
| coletado_em | timestamp | NOT NULL | Momento da coleta, distinto das datas processuais. |
| status_vinculo | enum (vinculado, pendente, descartado) | NOT NULL | Controla a associação ao processo. |

Regra de deduplicação: UNIQUE(hash_conteudo, tribunal, COALESCE(processo_id, numero_processo_bruto)). O mesmo texto pode gerar atos distintos em processos distintos, portanto o hash isolado é insuficiente.

### 3.3 Entidade: prazo

Propósito: interpretação calculada a partir de uma publicação; versionada, nunca sobrescrita.

| Campo | Tipo | Restrição | Observação |
|---|---|---|---|
| id | uuid | PK | Chave primária. |
| publicacao_id | FK publicacao | NOT NULL | Origem obrigatória do prazo. |
| processo_id | FK processo | NOT NULL | Processo vinculado. |
| tipo | enum (legal, interno, contratual) | NOT NULL | Natureza do prazo. |
| data_inicio | date | NOT NULL | Início da contagem. |
| dias | int | NOT NULL | Quantidade de dias. |
| tipo_contagem | enum (dias_uteis, dias_corridos) | NOT NULL | Modalidade de contagem. |
| data_fim | date | NOT NULL | Data de vencimento calculada. |
| status | enum (aberto, cumprido, perdido, suspenso, cancelado) | NOT NULL | Situação corrente. |
| responsavel_id | FK users | NOT NULL | UM único responsável pelo prazo. |
| versao | int | NOT NULL, default 1 | Versão corrente. |
| prazo_anterior_id | FK prazo (self) | NULLABLE | Encadeia a versão anterior. |
| motivo_recalculo | text | — | Justificativa quando há recálculo. |
| criado_em | timestamp | NOT NULL | Auditoria de registro. |

Regra de versionamento: recalcular um prazo gera NOVA VERSÃO, com incremento de versao e preenchimento de motivo_recalculo. Campos de prazo nunca residem na tabela publicacao.

### 3.4 Entidade: prazo_versao

Propósito: histórico imutável de cada versão do prazo, permitindo auditoria completa.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| prazo_id | FK prazo | NOT NULL |
| versao | int | NOT NULL |
| data_inicio | date | — |
| dias | int | — |
| data_fim | date | — |
| motivo | text | — |
| autor_id | FK users | — |
| criado_em | timestamp | — |

### 3.5 Entidade: feriado

Propósito: base do cálculo de prazos em dias úteis.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| data | date | NOT NULL |
| abrangencia | enum (nacional, estadual, municipal) | NOT NULL |
| tribunal | string | nullable |
| descricao | string | — |

Observação técnica: a tabela de feriados é necessária, porém insuficiente isoladamente. O cálculo de prazo em dias úteis também depende de suspensões de expediente forense determinadas por portaria do tribunal e de recessos. Recomenda-se tratar o cálculo como serviço isolado, com regras versionadas, apresentando a memória de cálculo ao usuário e exigindo confirmação humana antes da consolidação.

### 3.6 Fluxo de publicação não vinculada

Quando uma publicação chega sem processo correspondente na base (situação comum em filtros por OAB), ela é persistida com `status_vinculo = pendente` e `processo_id` nulo. Esses registros alimentam uma fila de trabalho de vinculação, e não devem ser tratados como descarte. Publicação pendente representa prazo potencialmente em curso sem responsável atribuído, o que constitui o cenário de maior risco operacional do escritório.

## 4. Domínio 3 — Tarefa, Audiência e Contato

Este domínio sustenta a rotina operacional diária, com entidades independentes entre si, mas vinculáveis ao processo.

### 4.1 Entidade: tarefa

Propósito: atividade interna, vinculável a processo e/ou prazo.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| processo_id | FK processo | NULLABLE — tarefa pode existir sem processo |
| prazo_id | FK prazo | NULLABLE |
| titulo | string | NOT NULL |
| descricao | text | — |
| responsavel_id | FK users | NOT NULL |
| prioridade | enum | NOT NULL |
| status | enum (pendente, em_andamento, concluida, cancelada) | NOT NULL |
| data_prevista | date | — |
| data_conclusao | date | — |
| criado_por | FK users | — |

### 4.2 Entidade: audiencia

Propósito: compromisso processual com data, modalidade e status próprios.

Nota de modelagem: audiência é entidade própria e não uma tarefa com sinalizador. Ela possui atributos que não existem em tarefa (modalidade, local ou link, tipo de audiência, redesignação) e ciclo de vida distinto.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| processo_id | FK processo | NOT NULL |
| tipo | enum (conciliacao, instrucao, julgamento, una, oitiva) | NOT NULL |
| data_hora | timestamp | NOT NULL |
| modalidade | enum (presencial, remota, hibrida) | NOT NULL |
| local_ou_link | string | — |
| orgao | string | — |
| status | enum (designada, realizada, cancelada, redesignada) | NOT NULL |
| observacoes | text | — |

### 4.3 Entidade: contato

Propósito: agenda unificada de pessoas relacionadas ao escritório.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| nome | string | NOT NULL |
| tipo | enum (cliente, parte_contraria, advogado, perito, tribunal, fornecedor) | NOT NULL |
| cpf_cnpj | string | — |
| email | string | — |
| telefone | string | — |
| whatsapp | string | — |
| origem | enum (site, whatsapp, indicacao, manual) | — |
| responsavel_id | FK users | — |
| ativo | boolean | default true |

## 5. Domínio 4 — Financeiro com Rateio

Este domínio concentra receitas e despesas com divisão entre os sócios do escritório. A regra de divisão vigente é 50%, 30% e 20%, com a particularidade de que, em determinados casos, a parcela de 30% não é distribuída ao seu beneficiário e o valor correspondente é acrescido à parcela de 50%. Essa exceção é modelada como regra própria com vigência, e não como caso especial em código.

### 5.1 Regra central do rateio

O rateio é uma entidade configurável com vigência temporal, e nunca um campo calculado no lançamento. O resultado efetivamente aplicado é congelado no momento do lançamento, em tabela própria.

### 5.2 Entidade: lancamento

Propósito: movimentação financeira de receita ou despesa.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| tipo | enum (receita, despesa) | NOT NULL |
| categoria | string | — |
| descricao | string | — |
| valor | decimal(15,2) | NOT NULL |
| data_competencia | date | NOT NULL |
| data_vencimento | date | — |
| data_pagamento | date | — |
| status | enum (previsto, pago, atrasado, cancelado) | NOT NULL |
| processo_id | FK processo | NULLABLE |
| area_id | FK area | NULLABLE |
| contato_id | FK contato | — |
| origem | enum (manual, webhook_mercadopago, importacao) | NOT NULL |
| idempotency_key | string | UNIQUE |

Nota sobre idempotência: o campo `idempotency_key` é obrigatório na prática para integrações via webhook. Provedores de pagamento reenviam notificações, e sem essa chave o mesmo pagamento gera lançamentos duplicados.

### 5.3 Entidade: regra_rateio

Propósito: configuração de divisão com vigência temporal.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| nome | string | NOT NULL |
| vigencia_inicio | date | NOT NULL |
| vigencia_fim | date | NULLABLE |
| ativo | boolean | default true |

### 5.4 Entidade: regra_rateio_item

Propósito: participação de cada beneficiário dentro de uma regra.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| regra_rateio_id | FK regra_rateio | NOT NULL |
| beneficiario_id | FK contatos ou users | NOT NULL |
| percentual | decimal(5,2) | NOT NULL |
| papel | enum (socio_50, socio_30, socio_20) | — |

Restrições: UNIQUE(regra_rateio_id, beneficiario_id); CHECK de integridade: a soma dos percentuais de uma mesma regra deve totalizar 100.

### 5.5 Entidade: rateio_aplicado

Propósito: snapshot do rateio efetivamente aplicado a um lançamento.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| lancamento_id | FK lancamento | NOT NULL |
| regra_rateio_id | FK regra_rateio | NOT NULL |
| beneficiario_id | FK contatos ou users | NOT NULL |
| percentual_aplicado | decimal(5,2) | NOT NULL |
| valor_aplicado | decimal(15,2) | NOT NULL |
| congelado_em | timestamp | NOT NULL |

Regra de congelamento: o resultado é congelado no momento do lançamento. Isso permite abrir um lançamento de dois anos atrás e verificar exatamente como foi dividido naquele dia, ainda que a regra tenha sido alterada posteriormente.

### 5.6 Matriz de cenários de rateio

A tabela a seguir consolida como o rateio é escolhido em função do vínculo do lançamento.

| Cenário | Processo vinculado | Área vinculada | Rateio aplicado |
|---|---|---|---|
| Lançamento com processo | Sim | Sim | Rateio do processo |
| Lançamento por área | Não | Sim | Rateio da área |
| Lançamento geral | Não | Não | Rateio padrão do escritório |
| Lançamento misto | Sim | Sim | Rateio do processo prevalece |

Observação: essa matriz precisa estar explícita na especificação porque é o ponto onde regras de divisão se tornam ambíguas ao longo do uso.

## 6. Domínio 5 — Auditoria e Integração

### 6.1 Entidade: log_auditoria

Propósito: registro imutável de toda ação relevante no sistema.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| usuario_id | FK users | NOT NULL |
| acao | enum (criar, editar, excluir, visualizar_sigiloso, exportar) | NOT NULL |
| entidade | string | NOT NULL |
| entidade_id | uuid | — |
| dados_antes | json | — |
| dados_depois | json | — |
| ip | string | — |
| criado_em | timestamp | NOT NULL |

Justificativa: em escritório de advocacia, o log de auditoria não é recurso opcional de diagnóstico, mas instrumento de defesa. O rastreamento específico das ações de visualização de processo sigiloso e de exportação atende simultaneamente às exigências de sigilo profissional e à Lei Geral de Proteção de Dados.

### 6.2 Entidade: integracao_coleta

Propósito: monitoramento da saúde de cada coletor de publicações.

| Campo | Tipo | Restrição |
|---|---|---|
| id | uuid | PK |
| fonte | enum | NOT NULL |
| ultima_execucao | timestamp | — |
| ultimo_sucesso | timestamp | — |
| status | enum (ok, degradado, falha) | NOT NULL |
| ciclos_falha_consecutivos | int | default 0 |
| ultimo_erro | text | — |

Regra de alerta: três ciclos consecutivos de falha geram alerta ao administrador. A falha silenciosa é o pior cenário possível, pois o advogado confia no painel e deixa de conferir manualmente, perdendo prazo sem perceber.

## 7. Relacionamentos consolidados

- processo 1:N processo_parte; parte 1:N processo_parte (relação N:N materializada).
- processo N:1 classe_processual; processo N:1 area.
- processo 1:N advogado_vinculado.
- publicacao N:1 processo (opcional, via processo_id).
- prazo N:1 publicacao (obrigatório) e N:1 processo.
- prazo 1:N prazo_versao.
- prazo 1:N tarefa; processo 1:N tarefa (opcional).
- processo 1:N audiencia.
- lancamento N:1 processo (opcional), N:1 area (opcional), N:1 contato.
- lancamento 1:N rateio_aplicado; regra_rateio 1:N regra_rateio_item; regra_rateio 1:N rateio_aplicado.

## 8. Decisões que não podem ser revertidas

As sete decisões a seguir são estruturais. Alterá-las após o sistema entrar em operação exige migração de dados históricos e revisão de integrações já ativas.

- **Publicação e prazo em tabelas separadas.** Fato bruto nunca é o prazo; a interpretação é versionada.
- **Rateio como entidade com vigência e congelamento.** Nunca campo calculado; snapshot imutável por lançamento.
- **Deduplicação por hash em publicação.** Restrição UNIQUE(hash_conteudo, tribunal, COALESCE(processo_id, numero_processo_bruto)).
- **Log de auditoria desde o dia 1.** Instrumento de defesa do escritório, não recurso opcional.
- **Prazo com um único responsável.** responsavel_id NOT NULL, sem responsabilidade difusa.
- **Publicação com processo_id opcional e status_vinculo.** Permite receber publicações antes do cadastro do processo.
- **Cálculo de prazo separado da coleta.** O coletor persiste fatos brutos; a interpretação ocorre em camada própria.

## 9. Salvaguardas operacionais recomendadas

O modelo de dados por si só não garante a integridade operacional. Recomenda-se implementar, como parte do núcleo, as salvaguardas a seguir.

- Redistribuição em lote de prazos abertos quando um usuário é desativado, com registro em log_auditoria.
- Alerta automático para prazo cujo responsável esteja inativo.
- Apresentação da memória de cálculo do prazo ao usuário, com confirmação explícita antes da consolidação.
- Fila de trabalho visível para publicações com status_vinculo pendente, com escalonamento por tempo.
- Monitoramento ativo de degradação dos coletores, com alerta ao administrador após três falhas consecutivas.

## 10. Próximos passos

- Validação deste modelo com a equipe do escritório, especialmente os domínios de prazo e rateio.
- Especificação detalhada do fluxo de estados de prazo e das permissões de transição.
- Modelagem detalhada do domínio financeiro, incluindo a matriz completa de cenários de rateio.
- Definição da camada de abstração de integrações, isolando coletores do núcleo do produto.
