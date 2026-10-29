# Infraestrutura do VPS — checklist

Este documento lista o que precisa ser configurado no VPS novo. Não contém senhas, chaves nem valores sensíveis. Credenciais são aplicadas manualmente no servidor ou no painel do EasyPanel.

Status: pendente. Marcar cada item ao concluir.

## 1. Segurança do servidor
- [ ] Firewall UFW: liberar apenas 22 (SSH), 80 (HTTP) e 443 (HTTPS).
- [ ] Bloquear a porta 3000 (painel direto do EasyPanel). O acesso passa a ser só pelo domínio com HTTPS.
- [ ] SSH somente com chave ed25519. Desativar login por senha (`PasswordAuthentication no`) após validar a chave.
- [ ] Senha do root alfanumérica, sem símbolos, guardada fora do repositório.
- [ ] fail2ban ativo, com `ignoreip` para o IP fixo de administração.
- [ ] Timezone `America/Sao_Paulo`.
- [ ] Atualizações do sistema aplicadas e reboot feito antes de instalar o EasyPanel.

## 2. Painel do EasyPanel
- [ ] Acesso ao EasyPanel por `painel.iekercosta.com.br`, com certificado Let's Encrypt.
- [ ] Criar o arquivo de rota separado (`painel.yaml`), com `priority: 100` e `certResolver: letsencrypt`. Não editar o `main.yaml`, que é gerenciado pelo EasyPanel.
- [ ] Validar o certificado emitido e a rota HTTP → HTTPS.

## 3. Aplicações
- [ ] Aplicação `dev`: branch `develop`, banco MySQL próprio, `.env` próprio, domínio de testes.
- [ ] Aplicação `prod`: branch `main`, banco MySQL próprio, `.env` próprio. Criar só depois da aprovação do ambiente `dev`.
- [ ] Banco de auditoria: conexão ao MySQL remoto compartilhado, com usuário que só tem SELECT e INSERT.
- [ ] Worker de fila (`queue:work`) e Reverb configurados em cada aplicação.

## 4. Domínios e DNS
Os nameservers de `djuricadvocacia.com.br` estão na Cloudflare. Os registros devem ser criados lá.

- [ ] `holocron.djuricadvocacia.com.br` → aplicação `prod` (IP do VPS novo, confirmar antes de criar o registro).
- [ ] `www.holocron.djuricadvocacia.com.br` → redirecionar para `holocron.djuricadvocacia.com.br`.
- [ ] `cliente.djuricadvocacia.com.br`: criar o registro e uma página provisória. A interface de acesso do cliente ao próprio processo será desenvolvida em fase posterior.
- [ ] Domínio de testes (`dev`): definir o subdomínio antes de criar a aplicação.

## 5. Verificações ao final
- [ ] `ufw status` mostra só 22, 80 e 443.
- [ ] Porta 3000 não responde externamente.
- [ ] Certificado válido em painel, holocron e cliente.
- [ ] Aplicação `dev` responde no domínio de testes e processa um job da fila.
