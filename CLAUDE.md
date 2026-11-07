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
- Dados do ambiente de testes são reais (decisão do administrador, 04/11/2026). O teste roda sempre com os dados reais do escritório.
- Migração de conteúdo do teste para a produção acontece somente na primeira publicação, feita a partir da `main`. Depois dela, teste e produção têm dados separados. A migração leva conteúdo, configurações e contas conectadas juntos, sem perda de conteúdo. Tokens do Google e do OneDrive, senhas de e-mail e segredos de 2FA são criptografados com a `APP_KEY`: a migração os recriptografa com a chave da produção (ou usa a mesma chave), para que as contas continuem conectadas sem novo login. Nenhum segredo vai para o repositório ou para o chat.
- Mudanças de configuração que afetam produção (`.env`, filas, Reverb, domínio) passam pelo mesmo fluxo.

## Ambientes
- Não existe ambiente de desenvolvimento local como referência. O sistema roda somente no VPS, em dois ambientes: teste (`dev`) e produção (`prod`).
- Testes de funcionamento são feitos no ambiente `dev`, não na máquina local.
- Desenvolvimento e testes: `holocron-dev.djuricadvocacia.com.br` (branch `develop`).
- Produção: `holocron.djuricadvocacia.com.br` (branch `main`).
- WebSocket (Reverb): subdomínio próprio por ambiente, `holocron-ws` e `holocron-dev-ws`, ver `docs/infraestrutura-vps.md`.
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
- Tarefas: estados gravados `pendente`, `feita`, `concluida` (D06, revisada em 03/11/2026: `em_andamento` e `cancelada` foram removidos). Atrasada é calculada: pendente com data passada. Feita é marcada pelo responsável e conferida por Advogado Principal ou Administrador, que conclui. Ao concluir, o sistema pergunta se deve criar a próxima tarefa do mesmo processo.
- Vínculo com o DataJud (regra de 04/11/2026, regras detalhadas a definir): cada processo pode ser vinculado ou desvinculado do tribunal. Vinculado, a consulta de andamentos e movimentações no DataJud roda automaticamente. Na lista e na ficha, o vínculo aparece como ícone de wi-fi: verde quando vinculado; quando desvinculado, só o contorno em cinza. Publicações do DJEN que chegarem para um processo vinculado entram na linha do tempo.
- Tarefas automáticas são geradas por workflow regrado, executado por worker de fila (D10). IA pode sugerir, mas um humano confirma. IA nunca cria prazo sozinha (D15).
- Prazo pode ter um ou mais responsáveis (decisão de 07/11/2026; qualquer usuário marcado é responsável, ver `prazo_responsaveis`). Recálculo gera nova versão em `prazo_historico` (D08). Nunca sobrescreve.
- Processo tem número CNJ de 20 dígitos, normalizado e único (D09). Partes pessoas jurídicas são identificadas por CNPJ.
- Permissões em três eixos: módulo, ação e registro. Seis papéis: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro, Atendimento. Matriz inicial em D35 (`docs/decisoes-complementares.md`), gravada em `permissoes_perfil`; habilidades `modulo.acao` (ex.: `financeiro.acessar`).
- 2FA TOTP obrigatório por padrão para todos os usuários. O administrador pode dispensar ou zerar o 2FA de um usuário, com motivo e auditoria (D33). Códigos de recuperação com hash. Recuperação de senha só pelo link do e-mail; a entrada seguinte exige o 2FA (D34). Regras de acesso D29 a D34 em `docs/decisoes-complementares.md`.

## Fases
- Fase 1 (concluída): especificação funcional e registro de decisões.
- Fase 2 (concluída no dev em 30/10/2026): projeto Laravel, autenticação com 2FA, layout base com paleta e sidebar, migrações da 0.1. Decisões D26 a D52 em `docs/decisoes-complementares.md`; divergências revisadas em `docs/divergencias-fase-2.md`.
- Fase 3: páginas do menu, na ordem de prioridade.
- Fase 4: integrações (OneDrive, Google Calendar e Meet, DataJud, Mercado Pago, WhatsApp, Webmail).
- Próxima fase (fora da 0.1): assinatura digital (D04), Portal do Cliente, IA de leitura de publicações.

## Identidade visual
- Sem preto na interface, exceto em textos (D36). Sidebar fixa na cor areia, `#E5E5DF`. Tela de entrada no mesmo areia.
- Acento `#A8A254` só para preenchimento. Texto oliva usa `#8A8444` ou `#6F6A32`. Nunca `#A8A254` puro como cor de texto.
- Cards com raio 14px. Pills do menu com raio 9px. Cards e painéis sem borda dura.
- Listas em tabela (contatos, processos, atendimentos, agenda, publicações, tarefas etc.): cabeçalho com colunas, linha separadora abaixo do cabeçalho e uma linha entre cada item (`divide-y divide-borda` no corpo, `border-b border-borda` no cabeçalho), com destaque ao passar o mouse. Decisão de 05/11/2026, pedido do administrador, revertendo a de 03/11/2026. Bordas fora das tabelas só na topbar e no menu.
- Tokens completos em `docs/contexto-v0.2.docx`, seção 4.
- Fonte padrão de 14px em todo o site (pedido de 04/11/2026: antes 16px, depois 14px, depois 13px, agora 14px de novo). Textos com tamanho relativo ao padrão usam 1rem mais ou menos os px pedidos (ex.: calc(1rem - 2px)). O seletor de fonte da topbar aumenta e diminui sem limite. Tamanho menor só quando o usuário pedir para um lugar específico; nesse caso, comentar no código o pedido.

## Ao trabalhar neste repositório
- Antes de implementar algo do modelo, conferir a revisão 1.1 e o registro de decisões.
- Se uma regra parecer conflitar com um documento, parar e perguntar. Não escolher em silêncio.
- Não criar padrão próprio de estrutura. Seguir a estrutura padrão do Laravel 11+.
- Não colocar segredos no repositório. Usar `.env`, e manter `APP_KEY` fora do backup.

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
