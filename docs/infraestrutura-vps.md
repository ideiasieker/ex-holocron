# Infraestrutura do VPS — checklist

Este documento lista o que precisa ser configurado no VPS novo. Não contém senhas, chaves nem valores sensíveis. Credenciais são aplicadas manualmente no servidor ou no painel do EasyPanel.

Status: seção 1 concluída em 30/10/2026, exceto a porta 3000. Demais seções pendentes. Marcar cada item ao concluir.

## 1. Segurança do servidor
- [x] Firewall UFW: liberar apenas 22 (SSH), 80 (HTTP) e 443 (HTTPS). Regra da 3000 removida em 30/10/2026.
- [x] Porta 3000 fechada em 30/10/2026: publicação removida do serviço `easypanel` (`docker service update --publish-rm published=3000,target=3000,protocol=tcp,mode=host easypanel`) e `serveOnIp=false` no painel. Para reabrir em emergência (pelo SSH): `docker service update --publish-add published=3000,target=3000,mode=host easypanel`. Conferir depois de cada atualização do EasyPanel, que pode recriar a porta.
- [x] Webhooks do GitHub (deploy automático): o EasyPanel os cria apontando para `http://177.153.20.49:3000/api/deploy/...`, que não funciona com a 3000 fechada. Em 30/10/2026 o endereço foi trocado para `https://painel.iekercosta.com.br/api/deploy/...` (mesmo token). Repetir sempre que o deploy automático for religado ou um serviço novo for criado (inclusive no `holocron-prod`, se um dia tiver deploy automático).
- [x] SSH somente com chave ed25519. Login por senha desativado (`/etc/ssh/sshd_config.d/10-holocron.conf`).
- [x] Usuário administrador `ieker`, com `sudo`. Login exige chave e senha (`AuthenticationMethods publickey,password`, bloco `Match User ieker` no fim do `/etc/ssh/sshd_config`).
- [ ] Senha do root alfanumérica, sem símbolos, guardada fora do repositório.
- [x] Acesso do Claude Code ao VPS por SSH com usuário próprio `claude` (não root), com chave dedicada `claude-code-holocron`, sem senha. `PermitRootLogin no`.
- [x] Esse usuário tem permissão apenas para o que é necessário ao deploy e aos testes (grupo `docker`, sem `sudo`). Atenção: o grupo `docker` equivale, na prática, a acesso root.
- [x] fail2ban ativo na jail `sshd` (5 tentativas em 10 min, banimento de 1 h). Sem `ignoreip`: os IPs de administração são dinâmicos. Em caso de bloqueio, usar o console web da KingHost.
- [x] Timezone `America/Sao_Paulo`.
- [x] Atualizações do sistema aplicadas e reboot feito (Ubuntu 24.04 LTS). Não migrar para 26.04 sem backup e teste do EasyPanel.

## 2. Painel do EasyPanel
- [x] Acesso ao EasyPanel por `painel.iekercosta.com.br`, com certificado Let's Encrypt. Configurado pelo próprio painel (Settings → Panel domain). O DNS de `iekercosta.com.br` fica na Hostinger, fora da Cloudflare.
- [x] ~~Arquivo de rota separado (`painel.yaml`)~~: desnecessário, o domínio do painel é uma configuração nativa do EasyPanel.
- [x] Validar o certificado emitido e a rota HTTP → HTTPS.

## 3. Aplicações
Decisão: não há ambiente de desenvolvimento local como referência. Todo desenvolvimento e teste roda nos dois ambientes do VPS: `dev` e `prod`.

- [x] Aplicação `dev`: projeto `holocron-dev` no EasyPanel, serviços `app` (web), `worker` (fila) e `db` (MySQL 8.4), branch `develop` com deploy automático, `.env` próprio no painel. O `worker` usa `CONTAINER_ROLE=worker`.
- [ ] Aplicação `prod`: branch `main`, banco MySQL próprio, `.env` próprio. Criar só depois da aprovação do ambiente `dev`.
- [x] Banco de auditoria (conectado no `dev` em 30/10/2026, usuário `u609769901_log_auditoria`, sem UPDATE nem DELETE): único para `dev` e `prod` (decisão de 30/10/2026), `u609769901_auditholocron` em `srv1281.hstgr.io:3306` (Hostinger), com o IP `177.153.20.49` liberado em MySQL Remoto. Cada registro grava o ambiente de origem (`APP_ENV`), para separar testes da produção. A primeira migração precisa de CREATE, ALTER e INDEX; depois, só SELECT e INSERT, se o painel da Hostinger permitir. Se não permitir, triggers bloqueiam UPDATE e DELETE. Credenciais só no `.env` do `app` e do `worker`, pelo painel.
- [ ] Worker de fila (`queue:work`) e Reverb configurados em cada aplicação. `dev`: pronto (WebSocket testado via Cloudflare em `holocron-dev-ws`). `prod`: pendente.

## 4. Domínios e DNS
Os nameservers de `djuricadvocacia.com.br` estão na Cloudflare. Os registros são criados lá.

Domínios definidos:

Decisão (30/10/2026): cada ambiente usa um subdomínio de um só nível, coberto pelo certificado gratuito da Cloudflare. Sem `www`.

- [ ] `holocron.djuricadvocacia.com.br`: produção (aplicação `prod`, branch `main`).
- [x] `holocron-dev.djuricadvocacia.com.br`: testes (aplicação `dev`, branch `develop`).
- [ ] `holocron-ws.djuricadvocacia.com.br` e `holocron-dev-ws.djuricadvocacia.com.br`: WebSocket do Reverb, um por ambiente.
- [ ] `cliente.djuricadvocacia.com.br`: página provisória. A interface de acesso do cliente será desenvolvida em fase posterior.
- [ ] `painel.iekercosta.com.br`: EasyPanel (ver seção 2).

Atenção ao configurar o Cloudflare:
- O certificado gratuito (Universal SSL) da Cloudflare cobre só um nível abaixo do domínio (`*.djuricadvocacia.com.br`). Por isso todos os endereços do Holocron têm um só nível (`holocron-dev`, `holocron-ws`), e não `dev.holocron` ou `www.holocron`.
- O Let's Encrypt, usado pelo Traefik, valida o domínio por HTTP-01. Com o proxy da Cloudflare ativo (nuvem laranja), essa validação pode falhar. Opções: usar o desafio DNS-01 do Let's Encrypt, ou deixar o registro sem proxy durante a emissão e ativar depois.
- O Reverb usa WebSocket. A Cloudflare suporta WebSocket na porta 443, então `holocron-ws` e `holocron-dev-ws` devem passar pelo proxy na 443. Não expor a porta do Reverb diretamente.

## 4.1 Cloudflare: proteções a configurar
Checklist a ser conferido no painel da Cloudflare (não foi possível acessar daqui; conferir e marcar):
- [x] SSL/TLS em modo **Full (strict)**, com certificado válido na origem (zona inteira; a zona `.com.br` só tem o Holocron). Registro antigo `ws.djuricadvocacia.com.br` apagado.
- [ ] HSTS ativado, com `max-age` de pelo menos 6 meses, depois de confirmar HTTPS em todos os subdomínios.
- [ ] Sempre usar HTTPS e versão mínima de TLS 1.2.
- [ ] WAF (Web Application Firewall) ativo, com o conjunto de regras gerenciadas da Cloudflare.
- [ ] Bot Fight Mode ou Super Bot Fight Mode ativo. Cuidado: pode bloquear webhooks do Mercado Pago. Liberar esses caminhos por regra específica.
- [ ] Rate limiting na tela de login e na rota de 2FA, para reduzir tentativas de força bruta.
- [ ] Proteger o painel do EasyPanel (`painel.iekercosta.com.br`) com Cloudflare Access (login no próprio Cloudflare antes da tela). Restrição por IP não serve: os IPs de administração são dinâmicos.
- [x] Cloudflare Access no `holocron-dev` (30/10/2026): aplicativo "Holocron dev", política "Equipe" por e-mail, código por e-mail. O `holocron-dev-ws` fica fora, de propósito: o navegador abre o WebSocket sem passar pelo login.
- [ ] Desativar caches para rotas autenticadas do Holocron (regra de "Bypass cache" para `/login`, `/2fa`, `/api/*` e área logada).
- [ ] Proteção contra vazamento de IP real: manter o IP do VPS fora de registros de DNS antigos. Só a origem liberada no firewall da VPS para as faixas da Cloudflare, se possível.
- [ ] Webhooks do Mercado Pago: liberar o caminho sem o desafio do WAF, mas validar a assinatura do webhook na aplicação.

## 4.2 Firewall da VPS para a Cloudflare
- [ ] Liberar 80 e 443 apenas para as faixas de IP da Cloudflare. Enquanto 80 e 443 estiverem abertas para todos, quem souber o IP do VPS chega ao `holocron-dev` sem passar pelo Access. Atenção: `painel.iekercosta.com.br` não passa pela Cloudflare e precisaria de outra solução antes desse bloqueio.

## 5. Verificações ao final
- [x] `ufw status` mostra só 22, 80 e 443.
- [x] Porta 3000 não responde externamente.
- [ ] Certificado válido em painel, holocron e cliente.
- [x] Aplicação `dev` responde no domínio de testes e processa um job da fila.

## 6. Publicação: do `dev` para a produção
Decisão de 30/10/2026: produção com deploy manual, sempre depois do backup. O `dev` publica sozinho a cada push.

Ambientes no EasyPanel, mesma imagem (`Dockerfile`), configuração só no `.env` de cada serviço:

| Projeto | Branch | Deploy | Serviços |
|---|---|---|---|
| `holocron-dev` | `develop` | Automático a cada push | `app`, `worker`, `reverb`, `db` |
| `holocron-prod` | `main` | Manual, depois do backup | `app`, `worker`, `reverb`, `db` |

Passo a passo de uma publicação:
1. Todo código entra na `develop`. O push publica sozinho no `holocron-dev`.
2. Testar no `holocron-dev`, com dados fictícios (seeders).
3. Abrir pull request `develop` → `main` no GitHub, com a lista do que muda e as migrações incluídas. Mesclar com merge commit (sem squash), para as duas branches continuarem alinhadas.
4. Criar a tag da versão na `main` (ex.: `v0.1.0`).
5. Fazer backup do banco de produção.
6. No EasyPanel, fazer o deploy do `holocron-prod`, nesta ordem: `app` (roda as migrações), `worker` e `reverb`.
7. Conferir `https://holocron.djuricadvocacia.com.br/up` e os logs.

Regras:
- Nada é escrito direto na `main` nem no servidor. Correção urgente também passa por `develop` → pull request → `main`.
- Migrações rodam sozinhas no deploy do `app` (`AUTORUN_ENABLED=true`). Toda migração precisa funcionar com a versão anterior do código (só acrescentar; remover coluna ou tabela em uma publicação seguinte).
- Para voltar atrás: reverter o merge na `main` e refazer o deploy. Se uma migração alterou dados, restaurar o backup do passo 5.
- Mudança no `.env` de produção é feita no painel e anotada no pull request da publicação.
- Dados do `dev` são reais (decisão do administrador, 04/11/2026). O teste roda sempre com os dados reais do escritório.
- Cópia de dados do `dev` para a `prod` acontece somente na primeira publicação da produção. A cópia leva conteúdo, configurações e contas conectadas. Tokens do Google e do OneDrive, senhas de e-mail e segredos de 2FA são criptografados com a `APP_KEY`: são recriptografados com a chave da produção (ou a mesma chave é usada), para que as contas continuem conectadas sem novo login. Nenhum segredo vai para o repositório ou para o chat. Depois dessa primeira cópia, teste e produção têm dados separados.

## 7. Backups
Decisão de 30/10/2026: três destinos.
- [x] **VPS (local):** destino "Local Disk" do EasyPanel, em `/etc/easypanel/backups/<projeto>/`. Restauração rápida, mas não protege contra perda do servidor.
- [x] **Google Drive:** destino "Google Drive" conectado no EasyPanel e testado em 30/10/2026 (pasta de teste `holocron-teste`, pode ser apagada). É a cópia fora do servidor.
- [x] **Download:** cópia manual pelo painel, antes de cada deploy de produção (seção 6, passo 5).

Agendamentos (o painel usa UTC; `0 6 * * *` = 03:00 em Brasília):
- [x] `holocron-dev/db`: diário às 03:00, local, retenção de 7 cópias. Testado em 30/10/2026.
- [ ] `holocron-prod/db`: diário às 03:00, local e Google Drive. Criar junto com a produção.

Retenção (decisão de 01/11/2026, do administrador):
- Produção, cópia local no VPS: 14 cópias automáticas.
- Google Drive: cópias automáticas dos últimos 30 dias.
- Dev, cópia local: 7 cópias automáticas.
- Cópias manuais (download, antes de deploy de produção) não entram em nenhuma retenção.

## 8. Conferir antes de publicar a produção
- [x] Domínio raiz `djuricadvocacia.com.br`: Redirect Rule (301) da Cloudflare para `https://www.djuricadvocacia.com`. Testado em 30/10/2026.
- [ ] `www.djuricadvocacia.com.br`: responde 526 (o registro `www` existe, mas a regra não o cobre). Incluir na regra (`http.host in {"djuricadvocacia.com.br" "www.djuricadvocacia.com.br"}`) ou apagar o registro.
- [ ] Site do escritório (`djuricadvocacia.com`): respondia 503 em 30/10/2026, fora do Holocron. Confirmar que voltou, porque o redirecionamento do `.com.br` leva para lá.
- [ ] Acesso direto pelo IP: com 80 e 443 abertas para todos, quem souber o IP do VPS chega ao `holocron-dev` (e chegará ao `holocron`) sem passar pela Cloudflare nem pelo Access. Resolver junto com a seção 4.2, sem derrubar `painel.iekercosta.com.br`, que não passa pela Cloudflare.
- [ ] Ao publicar a produção: no dev, trocar `ONEDRIVE_SOMENTE_LEITURA` para `true` (app e worker), para o dev só ler as pastas reais (D58). Na produção, criar outro segredo do app Holocron no Entra ID e colocar no `.env` (`ONEDRIVE_CLIENT_ID`, `ONEDRIVE_TENANT_ID`, `ONEDRIVE_CLIENT_SECRET`). A assinatura da Agenda no Google já vem ligada nos dois ambientes (D57, revisto em 31/10/2026).
- [ ] 2FA ativado na conta do EasyPanel (`painel.iekercosta.com.br`).
- [ ] Usuário de auditoria `u609769901_log_auditoria` (Hostinger): manter só SELECT, INSERT e INDEX. CREATE e ALTER já retirados em 30/10/2026, depois da criação de `logs_auditoria`; liberar de novo só durante uma migração de auditoria. Falta retirar DELETE HISTORY e SHOW CREATE ROUTINE. Conferir com `php artisan auditoria:verificar-permissoes`.
- [ ] Apagar a chave SSH antiga `~/.ssh/vpsiekercosta` (não entra mais no servidor; acesso atual pelas chaves `ieker_holocron` e `holocron_claude`).
- [ ] Apagar `~/.github-easypanel-token` e revogar esse token no GitHub. O EasyPanel usa outro token, já configurado no painel.
- [ ] Apagar a pasta `holocron-teste` do Google Drive (backup de teste de 30/10/2026).
