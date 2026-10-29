# Infraestrutura do VPS — checklist

Este documento lista o que precisa ser configurado no VPS novo. Não contém senhas, chaves nem valores sensíveis. Credenciais são aplicadas manualmente no servidor ou no painel do EasyPanel.

Status: pendente. Marcar cada item ao concluir.

## 1. Segurança do servidor
- [ ] Firewall UFW: liberar apenas 22 (SSH), 80 (HTTP) e 443 (HTTPS).
- [ ] Bloquear a porta 3000 (painel direto do EasyPanel). O acesso passa a ser só pelo domínio com HTTPS.
- [ ] SSH somente com chave ed25519. Desativar login por senha (`PasswordAuthentication no`) após validar a chave.
- [ ] Senha do root alfanumérica, sem símbolos, guardada fora do repositório.
- [ ] Acesso do Claude Code ao VPS por SSH com usuário próprio (não root), com chave dedicada para esse acesso, sem senha. Desativar `PermitRootLogin` após validar o acesso.
- [ ] Esse usuário tem permissão apenas para o que é necessário ao deploy e aos testes (por exemplo, `docker` ou o próprio EasyPanel), não para alterar o sistema operacional.
- [ ] fail2ban ativo, com `ignoreip` para o IP fixo de administração.
- [ ] Timezone `America/Sao_Paulo`.
- [ ] Atualizações do sistema aplicadas e reboot feito antes de instalar o EasyPanel.

## 2. Painel do EasyPanel
- [ ] Acesso ao EasyPanel por `painel.iekercosta.com.br`, com certificado Let's Encrypt.
- [ ] Criar o arquivo de rota separado (`painel.yaml`), com `priority: 100` e `certResolver: letsencrypt`. Não editar o `main.yaml`, que é gerenciado pelo EasyPanel.
- [ ] Validar o certificado emitido e a rota HTTP → HTTPS.

## 3. Aplicações
Decisão: não há ambiente de desenvolvimento local como referência. Todo desenvolvimento e teste roda nos dois ambientes do VPS: `dev` e `prod`.

- [ ] Aplicação `dev`: branch `develop`, banco MySQL próprio, `.env` próprio, domínio de testes.
- [ ] Aplicação `prod`: branch `main`, banco MySQL próprio, `.env` próprio. Criar só depois da aprovação do ambiente `dev`.
- [ ] Banco de auditoria: conexão ao MySQL remoto compartilhado, com usuário que só tem SELECT e INSERT.
- [ ] Worker de fila (`queue:work`) e Reverb configurados em cada aplicação.

## 4. Domínios e DNS
Os nameservers de `djuricadvocacia.com.br` estão na Cloudflare. Os registros são criados lá.

Domínios definidos:
- [ ] `holocron.djuricadvocacia.com.br`: produção (aplicação `prod`, branch `main`).
- [ ] `www.holocron.djuricadvocacia.com.br`: redirecionar para `holocron.djuricadvocacia.com.br`.
- [ ] `dev.holocron.djuricadvocacia.com.br`: testes (aplicação `dev`, branch `develop`).
- [ ] `www.dev.holocron.djuricadvocacia.com.br`: redirecionar para `dev.holocron.djuricadvocacia.com.br`.
- [ ] `ws.holocron.djuricadvocacia.com.br` e `ws.dev.holocron.djuricadvocacia.com.br`: WebSocket do Reverb, um por ambiente.
- [ ] `cliente.djuricadvocacia.com.br`: página provisória. A interface de acesso do cliente será desenvolvida em fase posterior.
- [ ] `painel.iekercosta.com.br`: EasyPanel (ver seção 2).

Atenção ao configurar o Cloudflare:
- O Let's Encrypt, usado pelo Traefik, valida o domínio por HTTP-01. Com o proxy da Cloudflare ativo (nuvem laranja), essa validação pode falhar. Opções: usar o desafio DNS-01 do Let's Encrypt, ou deixar o registro sem proxy durante a emissão e ativar depois.
- O Reverb usa WebSocket. A Cloudflare suporta WebSocket na porta 443, então `ws.*` deve passar pelo proxy na 443. Não expor a porta do Reverb diretamente.

## 4.1 Cloudflare: proteções a configurar
Checklist a ser conferido no painel da Cloudflare (não foi possível acessar daqui; conferir e marcar):
- [ ] SSL/TLS em modo **Full (strict)**, com certificado válido na origem.
- [ ] HSTS ativado, com `max-age` de pelo menos 6 meses, depois de confirmar HTTPS em todos os subdomínios.
- [ ] Sempre usar HTTPS e versão mínima de TLS 1.2.
- [ ] WAF (Web Application Firewall) ativo, com o conjunto de regras gerenciadas da Cloudflare.
- [ ] Bot Fight Mode ou Super Bot Fight Mode ativo. Cuidado: pode bloquear webhooks do Mercado Pago. Liberar esses caminhos por regra específica.
- [ ] Rate limiting na tela de login e na rota de 2FA, para reduzir tentativas de força bruta.
- [ ] Regra para bloquear acesso ao painel do EasyPanel (`painel.iekercosta.com.br`) a partir de IPs que não sejam os do escritório, ou com Cloudflare Access (login no próprio Cloudflare antes da tela).
- [ ] Cloudflare Access, se possível, também para `dev.*`: o ambiente de testes não deve ficar aberto ao público.
- [ ] Desativar caches para rotas autenticadas do Holocron (regra de "Bypass cache" para `/login`, `/2fa`, `/api/*` e área logada).
- [ ] Proteção contra vazamento de IP real: manter o IP do VPS fora de registros de DNS antigos. Só a origem liberada no firewall da VPS para as faixas da Cloudflare, se possível.
- [ ] Webhooks do Mercado Pago: liberar o caminho sem o desafio do WAF, mas validar a assinatura do webhook na aplicação.

## 4.2 Firewall da VPS para a Cloudflare
- [ ] Liberar 80 e 443 apenas para as faixas de IP da Cloudflare, se a proteção for ativada. Caso contrário, manter 80 e 443 abertas e confiar no WAF.

## 5. Verificações ao final
- [ ] `ufw status` mostra só 22, 80 e 443.
- [ ] Porta 3000 não responde externamente.
- [ ] Certificado válido em painel, holocron e cliente.
- [ ] Aplicação `dev` responde no domínio de testes e processa um job da fila.
