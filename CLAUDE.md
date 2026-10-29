# Holocron — instruções para o Claude Code

Holocron é um ERP + CRM de gestão para escritório de advocacia. Primeiro cliente e instalação de referência: Djuric Advocacia. Versão atual: 0.1.

Documentos de referência (fonte de verdade, nesta ordem em caso de conflito):
1. `docs/decisoes-v7.docx` — decisões D01 a D25. Não reabrir sem motivo novo.
2. `docs/contexto-v0.2.docx` — produto, stack, convenções, regras de negócio, fases.
3. `docs/modelo-dados-revisao-1.1.docx` — modelo de dados (complementa a versão 1.0).
4. `docs/especificacao-funcional-v0.1.docx` — telas, menu e fluxos detalhados.

## Fluxo de desenvolvimento e publicação (obrigatório)
- Todo desenvolvimento acontece na branch `develop`, com deploy no ambiente de testes (`dev`), com banco e `.env` próprios.
- Nenhum código é escrito direto na `main`, nem no servidor de produção.
- Só depois de funcional e aprovado, a `develop` é mesclada na `main` (pull request), e a `main` é publicada em produção.
- Dados de produção nunca são copiados para o ambiente de testes. Usar seeders com dados fictícios.
- Mudanças de configuração que afetam produção (`.env`, filas, Reverb, domínio) passam pelo mesmo fluxo.

## Ambientes
- Não existe ambiente de desenvolvimento local como referência. O sistema roda somente no VPS, em dois ambientes: teste (`dev`) e produção (`prod`).
- Testes de funcionamento são feitos no ambiente `dev`, não na máquina local.
- Desenvolvimento e testes: `dev.holocron.djuricadvocacia.com.br` (branch `develop`).
- Produção: `holocron.djuricadvocacia.com.br` (branch `main`).
- WebSocket (Reverb): usar subdomínio próprio `ws.holocron...` por ambiente, ver `docs/infraestrutura-vps.md`.
- Cada ambiente tem banco, `.env` e `APP_KEY` próprios.

## Stack
- Laravel 11+, PHP 8.3, Blade, Tailwind CSS, Alpine.js.
- MySQL: banco principal e banco de auditoria (MySQL remoto compartilhado, separado).
- Laravel Reverb para WebSocket. Fila com driver `database` e worker dedicado.
- Arquivos no OneDrive via Microsoft Graph. Sem disco local como fonte (D02).
- Single-tenant: um repositório, N instalações, cada uma com seu `.env`, banco, domínio e identidade visual.

## Convenções obrigatórias
- Chave primária: `id` bigint AUTO_INCREMENT. Entidades expostas a URL, integrações ou coletores também têm `codigo_publico` uuid (D01).
- IDs nunca são reaproveitados.
- Tabelas em português, snake_case, plural. Models em português, PascalCase, singular.
- Usar a tabela nativa `users` do Laravel.
- Toda entidade tem: `id`, timestamps, `deleted_at`, `excluido_por`, `excluido_em`, `motivo_exclusao`.
- `$fillable` explícito em todo model. Nunca `$guarded = []`.
- Busca ignora acentos e maiúsculas. Campos pesquisáveis são normalizados ao salvar.
- Auditoria obrigatória em criação, alteração e exclusão (com diff antes/depois), além de login, logout, tentativas falhas e aprovações (D14).
- Toda ação recarrega a página. Sem SPA. Alpine.js só para menu e interações locais.

## Regras de negócio que não podem ser alteradas sem registro
- Exclusão é soft delete. Hard delete só com aprovação do administrador, via `solicitacoes_exclusao`. Restauração só pelo administrador, com o mesmo ID.
- Rateio (D11 a D19):
  - Beneficiário é usuário ou contato externo (quem fez a indicação).
  - Escopos: caso, processo, área ou global. Não existem escopos cliente ou usuário.
  - Caso e processo usam a mesma regra. O caso herda a regra ao virar processo. Processo que nasce direto recebe seleção do administrador.
  - Não há precedência automática. A regra é escolhida em campo próprio, e o administrador é notificado ao criar caso ou processo.
  - Pagamentos e rateios ficam bloqueados enquanto não houver regra selecionada.
  - O resultado é congelado em `lancamento_rateio`. Mudança de regra só afeta lançamentos futuros.
- Bloqueio de honorários (D20 a D25):
  - Tarefa ou prazo em atraso gera notificação ao administrador e bloqueia os honorários do usuário até liberação manual.
  - O bloqueio vale só para honorários. Salário não é afetado (D21).
  - Honorários bloqueados são acumulados em `valores_retidos` e pagos na liberação.
  - O usuário é notificado com o valor retido e os processos em atraso. O administrador recebe o valor a pagar quando não há mais pendências.
  - O administrador tem painel com total devido por usuário e situação de bloqueio.
- E-mail e Mensagens (D26 a D28, ver `docs/decisoes-complementares.md`):
  - Administrador vê qualquer e-mail ou mensagem, com registro na auditoria.
  - Cada outro usuário vê apenas os próprios e-mails, pelo alias cadastrado.
  - Mensagens internas e e-mails podem ser vinculados a processo. Sugestão automática por número CNJ nunca é aplicada sem confirmação.
  - Enviados é gravado pelo próprio sistema. Recebidos e Enviados são agrupados por conversa.
- Tarefas: estados `pendente`, `em_andamento`, `feita`, `concluida`, `cancelada` (D06). `cancelada` é evento de negócio, não exclusão.
- Tarefas automáticas são geradas por workflow regrado, executado por worker de fila (D10). IA pode sugerir, mas um humano confirma. IA nunca cria prazo sozinha (D15).
- Prazo tem responsável único. Recálculo gera nova versão em `prazo_historico` (D08). Nunca sobrescreve.
- Processo tem número CNJ de 20 dígitos, normalizado e único (D09). Partes pessoas jurídicas são identificadas por CNPJ.
- Permissões em três eixos: módulo, ação e registro. Seis papéis: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro, Atendimento.
- 2FA TOTP obrigatório para todos os usuários. Códigos de recuperação com hash.

## Fases
- Fase 1 (concluída): especificação funcional e registro de decisões.
- Fase 2: projeto Laravel, autenticação com 2FA, layout base com paleta e sidebar, migrações da 0.1.
- Fase 3: páginas do menu, na ordem de prioridade.
- Fase 4: integrações (OneDrive, Google Calendar e Meet, DataJud, Mercado Pago, WhatsApp, Webmail).
- Próxima fase (fora da 0.1): assinatura digital (D04), Portal do Cliente, IA de leitura de publicações.

## Identidade visual
- Sidebar preta sólida, `#000000`, fixa.
- Acento `#A8A254` só para preenchimento. Texto oliva usa `#8A8444` ou `#6F6A32`. Nunca `#A8A254` puro como cor de texto.
- Cards com raio 14px. Pills do menu com raio 9px. Sem linhas divisórias nem bordas duras.
- Tokens completos em `docs/contexto-v0.2.docx`, seção 4.

## Ao trabalhar neste repositório
- Antes de implementar algo do modelo, conferir a revisão 1.1 e o registro de decisões.
- Se uma regra parecer conflitar com um documento, parar e perguntar. Não escolher em silêncio.
- Não criar padrão próprio de estrutura. Seguir a estrutura padrão do Laravel 11+.
- Não colocar segredos no repositório. Usar `.env`, e manter `APP_KEY` fora do backup.

---

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
