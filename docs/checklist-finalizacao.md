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
24. [?] Permissões: edição da matriz (E2). Verificar se a tela grava as alterações.
25. [→ pós-produção] WhatsApp Business: cadastros de Atendentes, Tratamentos e Respostas. Fica para depois da produção; falta definir se o atendimento será manual ou por agentes de IA.
26. [x] Relatórios: exportação em Excel, PDF, Word e impressão, além do CSV (commit 3b3080c). [x] Exportação nas listas dos demais módulos (commits 83dd68a e 64b4e9c): CSV, Excel, PDF, Word e impressão. E-mails exportam só cabeçalhos e ficam na auditoria. Confirmar que cada um dos 10 relatórios tem dados.
27. [?] Financeiro: caixas múltiplas com transferências, centros de custo, faturamento por advogado, extrato de estagiário, extrato mensal em PDF/Excel no OneDrive. Verificar cada um.
28. [?] Financeiro: o campo financeiro do atendimento alimenta a geração do contrato (divergência 17).
29. [?] Agenda: alertas D-15, D-7, D-3 e D-1, "Vence hoje" e "Atrasado"; sincronização com o Google Calendar.
30. [x] Botão "+" leva às telas de criação (evento, tarefa, audiência etc.) e os resultados da busca levam às fichas reais (divergências 92 e 93), verificado no código em 02/11/2026.
31. [?] Modelos de documentos: editor com timbrado oficial e campos dinâmicos (Escritório, Cliente, Processo).
32. [?] Fichas de contato, processo, caso e tarefa: abas completas, conforme a especificação 8.1.
33. [ ] Processo: envolvidos vindos da consulta pública pelo DataJud (divergência 19); pasta no OneDrive criada com o processo (divergência 27).

## D. Fase 4: integrações e cobrança

34. [→ pós-produção] Mercado Pago: link de pagamento, preço dinâmico, webhook e baixa automática. Fica para depois da produção (decisão de 02/11/2026; sem chaves ainda). Hoje a cobrança por e-mail já existe, sem link de pagamento.
35. [→ pós-produção] WhatsApp Business (API): disparos automáticos. Fica para depois da produção. Envio manual pelo wa.me já funciona.
36. [ ] Google Calendar: hoje só cria a reunião com link do Meet para atendimentos. Não há sincronização da agenda com o Google (nos dois sentidos). Falta decidir direção e escopo.
37. [→ pós-produção] Integração Inteligência Artificial em Configurações. Fica para depois da produção.
38. [x] OABs monitoradas: cadastro na tela (usuário do escritório, externo ou sociedade, com destinatários) e coleta pelo Comunica PJe, verificados no código em 02/11/2026.
39. [x] DataJud: capa do processo, andamentos e atualização automática pela publicação.
40. [x] Webmail: sincronização IMAP e aba de e-mails em Mensagens.

## E. Decisões em aberto

41. [ ] D-17: o alerta de conflito marca só o contato, ou também lista os processos?
42. [ ] D-22: validação técnica da gravação automática e das legendas do Meet.
43. [ ] D-23: confirmar o menu (Atendimento com agenda virtual, Casos com filtro Convertidos, identidade de envio por alias em Mensagens, Google em Atendimento e Agenda).
44. [ ] Cor da sidebar: `contexto-v0.2` diz preta (#000000); `CLAUDE.md` diz areia (#E5E5DF), pela decisão D36 de 31/10/2026. Confirmar.
45. [ ] Backup externo mensal: a especificação (8.2) diz OneDrive; a implementação usa o Google Drive. Confirmar.
46. [ ] Armazenamento: a especificação v0.1 diz "disco local"; o contexto v0.2 diz só OneDrive. Vale o contexto v0.2.
47. [ ] Nome da entidade de notificação, se for separada das notificações de tela (modelo 1.1, item 8).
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
- Suíte de testes: 516 passando, em 02/11/2026.
