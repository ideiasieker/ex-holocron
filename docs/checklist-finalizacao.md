# Checklist de finalização do Holocron

Atualizado em 02/11/2026. Ordem = prioridade para fechar a versão 0.1 e publicar em produção.

Legenda: [x] concluído e verificado · [ ] pendente · [?] existe no código, falta confirmar

## A. Bloqueadores para produção

1. [ ] Restauração de backup. Hoje o backup vai para o Google Drive, mas não há função para restaurar.
2. [ ] Aplicação `prod`: branch `main`, banco MySQL próprio, `.env` próprio, worker de fila e Reverb (`docs/infraestrutura-vps.md`). Criar só após aprovação do `dev`.
3. [ ] Merge `develop` → `main` por pull request. São 192 commits e 73 migrações novas; o banco de produção começa vazio.
4. [ ] Variáveis de produção: `APP_ENV=production`, `APP_DEBUG=false`, URL `holocron.djuricadvocacia.com.br`, chaves próprias, segredo do app no Entra ID de produção, `ONEDRIVE_SOMENTE_LEITURA` e `ONEDRIVE_PERMITIR_EXCLUSAO_TESTE` desligadas.
5. [ ] Chave da API DataJud cadastrada no EasyPanel de produção.
6. [ ] Plano de correções do Astrea (673 itens, 24 manuais), ainda não aplicado. Decidir antes: tarefas "feita" x "concluída", prazos sem dados no backup, 20 CNJ judiciais inválidos.
7. [x] Importações ligadas automaticamente aparecem como aprovadas no teste (10.520 revisões corrigidas em 02/11/2026). [ ] Código: novas importações já seguem essa regra, mas confirmar antes de produção.
8. [ ] Backup diário de produção às 03h, local e no Drive (criar junto com a produção).
9. [ ] Segurança na Cloudflare: WAF, Bot Fight Mode com liberação dos webhooks do Mercado Pago, rate limit no login e no 2FA, bypass de cache nas rotas logadas, Cloudflare Access no painel do EasyPanel, HSTS, 2FA na conta do EasyPanel.
10. [ ] 80 e 443 liberadas só para as faixas de IP da Cloudflare (acesso direto pelo IP hoje está aberto).
11. [ ] Domínios: `www.djuricadvocacia.com.br` responde 526; site `djuricadvocacia.com` respondeu 503 em 30/10. Confirmar os dois.
12. [ ] Limpeza: apagar chave SSH antiga, apagar `~/.github-easypanel-token` e revogar o token, apagar a pasta `holocron-teste` no Drive, trocar a senha do root se for a de referência.

## B. E-mail e lembretes

13. [x] Envio transacional funcionando pelo `contato@djuricadvocacia.com` via Gmail (teste enviado em 02/11/2026).
14. [x] Assunto dos e-mails sem o prefixo "[Holocron]" (publicado no teste).
15. [x] Cada envio pelo transacional gera registro na auditoria (remetente, destinatários, assunto), publicado no teste.
16. [x] Resumo diário vai para todos os e-mails do cadastro do usuário ativo; não envia quando não há conteúdo.
17. [x] Usuários não recebem e-mail de notificação interna (só banco de dados).
18. [ ] Lembretes de 24h antes para clientes externos (audiência, evento, atendimento). Depende de autorizar a tabela de controle de envios (migração).
19. [ ] Status de envio e erro sem canal para os lembretes (D-34 a D-41). Depende do item 18.
20. [ ] Decidir se o SPF do domínio inclui o Google. Não é obrigatório: a política DMARC é `p=none`.

## C. Fase 3: páginas do menu

21. [→ pós-produção] Documentos › Criador de Peças, Jurisprudência e Inteligência Artificial: páginas provisórias. Ficam para depois da produção (decisão de 02/11/2026).
22. [x] Área de Trabalho. Painel de atrasos conta só tarefas em aberto com data passada (D-54, commit 412076c). Bloco de atividades com filtro "Minhas" ou "Do escritório", por usuário (commit 8999852). Tarefas sem data não existem (D-42).
23. [x] Usuários: cada usuário tem uma ficha de cadastro vinculada (contato), com as mesmas abas da ficha de contato. Commit 8999852. Verificar visualmente as abas antes de publicar.
24. [x] Permissões: a matriz grava e vale na verificação de acesso (teste ConfiguracoesSistemaTest::test_matriz_de_permissoes_salva_e_vale, verificado em 02/11/2026).
25. [→ pós-produção] WhatsApp Business: cadastros de Atendentes, Tratamentos e Respostas. Fica para depois da produção; falta definir se o atendimento será manual ou por agentes de IA.
26. [x] Relatórios: exportação em Excel, PDF, Word e impressão, além do CSV (commit 3b3080c). [x] Exportação nas listas dos demais módulos (commits 83dd68a e 64b4e9c): CSV, Excel, PDF, Word e impressão. E-mails exportam só cabeçalhos e ficam na auditoria. Confirmar que cada um dos 10 relatórios tem dados.
27. [x] Financeiro (commit 7bb71fe): pasta do OneDrive em Configurações › Financeiro; extrato mensal por caixa (xlsx e pdf) e listagem de lançamentos, automático no dia 1º às 06h e pelo botão; transferências entre caixas com aprovação do administrador (só aprovadas entram nos saldos); remuneração de estagiários (salário por estagiário, com extrato e total). Faturamento por advogado: coberto pelo relatório Advogado. Centro de custo: fora do escopo (decisão). Migrações novas (3) ainda não publicadas: aguardam publicação no teste.
28. [x] Dados financeiros da proposta alimentam a geração do contrato (valor inicial, parcelas) pelos campos do modelo (TagsDocumento). Verificado em 02/11/2026.
29. [x] Alertas da agenda: rótulos "Faltam N dias", "Vence hoje" e "Atrasado" conforme o D55, aviso ao responsável dois dias úteis antes do prazo (comando diário). Os avisos D-15/D-7/D-3/D-1 foram substituídos pelo D55. Sincronização com Google: item 36.
30. [x] Botão "+" leva às telas de criação (evento, tarefa, audiência etc.) e os resultados da busca levam às fichas reais (divergências 92 e 93), verificado no código em 02/11/2026.
31. [x] Modelos de documentos: mantido o Word no OneDrive (decisão). Campos agrupados por Escritório, Cliente, Processo, Caso, Contrato e Data. Grupo Escritório preenchido em Configurações › Escritório (nome, endereço, telefone, e-mail, OAB, advogado responsável, banco e Pix). Os dados ainda precisam ser preenchidos pelo administrador.
32. [x] Fichas verificadas: contato, caso e tarefa com as abas da especificação; processo com aba Financeiro, status do monitoramento DataJud e favoritos (commit de favoritos, 02/11/2026).
33. [x] Processo: pasta no OneDrive criada automaticamente. Envolvidos pelo DataJud: fora do escopo. Consulta real em 02/11/2026 (processo de teste, só nomes de campos, sem valores): a resposta da API pública traz classe, sistema, formato, tribunal, grau, movimentos, órgão julgador, assuntos e nível de sigilo, e nenhum campo de partes ou polo. Os envolvidos continuam sendo cadastrados manualmente.

## D. Fase 4: integrações e cobrança

34. [→ pós-produção] Mercado Pago: link de pagamento, preço dinâmico, webhook e baixa automática. Fica para depois da produção (decisão de 02/11/2026; sem chaves ainda). Hoje a cobrança por e-mail já existe, sem link de pagamento.
35. [→ pós-produção] WhatsApp Business (API): disparos automáticos. Fica para depois da produção. Envio manual pelo wa.me já funciona.
36. [x] Google Agenda conforme D57: botão "Adicionar ao Google Agenda" em evento, audiência e prazo, e assinatura iCalendar por usuário (verificado em 02/11/2026). Sincronização por API não foi escolhida.
37. [→ pós-produção] Integração Inteligência Artificial em Configurações. Fica para depois da produção.
38. [x] OABs monitoradas: cadastro na tela (usuário do escritório, externo ou sociedade, com destinatários) e coleta pelo Comunica PJe, verificados no código em 02/11/2026.
39. [x] DataJud: capa do processo, andamentos e atualização automática pela publicação.
40. [x] Webmail: sincronização IMAP e aba de e-mails em Mensagens.

## E. Decisões em aberto

41. [x] D-17: o alerta de conflito marca só o contato (decidido em 02/11/2026). Não lista mais processos nem casos.
42. [~] D-22: Meet automático e busca da gravação implementados e publicados no teste (busca 24 horas após a data agendada, até 14 dias). Teste completo com gravação real adiado pelo administrador para depois. Pré-requisitos já feitos: API Google Meet ativada e conta reconectada (02/11/2026).
43. [x] D-23 conferido no código em 02/11/2026: filtro Convertidos em Casos; atendimento virtual com link do Meet; Google (Meet e Agenda) em Atendimento e Agenda; envio por alias em Mensagens (conta por usuário). Confirmado pelo administrador como "conferir no sistema".
44. [x] Cor da sidebar: areia (D36) por padrão, podendo mudar pela Aparência (decidido em 02/11/2026).
45. [x] Backup externo: Google Drive (decidido em 02/11/2026). A especificação 8.2 diz OneDrive; esta decisão a substitui.
46. [x] Armazenamento: vale só o OneDrive (decidido em 02/11/2026).
47. [x] Notificações de tela e e-mail não são entidades separadas (decidido em 02/11/2026).
48. [→ pós-produção] Sugestões de IA para publicações (divergência 35). Fica para depois da produção.

## F. Ajustes finos (pedido do administrador, antes da publicação)

49. [ ] Ajustes de exibição e estética.

## G. Pós-produção (fora da publicação inicial)

- Documentos: Criador de Peças, Jurisprudência e Inteligência Artificial (item 21).
- WhatsApp Business: cadastros e definição entre atendimento manual ou por agentes de IA (item 25).
- WhatsApp Business (API) com disparos automáticos (item 35).
- Integração de Inteligência Artificial em Configurações (item 37) e sugestões de IA para publicações (item 48).
- Mercado Pago: link de pagamento, preço dinâmico, webhook e baixa automática (item 34).

## Concluído (referência)

- Importação do Astrea com revisão e aprovação.
- Coleta de publicações pelo Comunica PJe (DJEN).
- Pastas do OneDrive, com numeração e correção de duplicidades.
- 2FA, auditoria e migrações no teste (73 rodadas, 0 pendentes).
- Suíte de testes: 590 passando, em 02/11/2026.
