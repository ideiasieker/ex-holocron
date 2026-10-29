# Tarefas iniciais — Fase 2 (base de código)

Objetivo: projeto Laravel funcionando com autenticação, 2FA, layout base e migrações das entidades da 0.1. Ordem respeita dependências. Cada tarefa tem critério de aceite.

Antes de começar: ler `CLAUDE.md` e os documentos em `docs/`. Em caso de conflito entre documentos, parar e perguntar.

## Bloco A — Projeto e infraestrutura

**A1. Instalar Laravel 11+ e Laravel Boost**
- Criar a aplicação Laravel 11+ com PHP 8.3, na estrutura padrão, sem padrões próprios.
- Instalar Laravel Boost e gerar as diretrizes (ver bloco do CLAUDE.md).
- Aceite: `php artisan about` roda sem erro com PHP 8.3 e Laravel 11+.

**A2. Configurar ambiente e banco principal**
- `.env.example` com MySQL principal e banco de auditoria separado, sem segredos.
- Conexão `auditoria` apontando para o MySQL remoto compartilhado (credenciais só no `.env`).
- Aceite: `php artisan migrate` roda contra o banco principal. Conexão de auditoria responde a um `SELECT 1`.

**A3. Fila e Reverb**
- Fila com driver `database`, worker dedicado (`queue:work`) documentado no README.
- Laravel Reverb instalado e configurado, sem canais ainda.
- Aceite: job de teste enfileirado é processado pelo worker.

**A4. Armazenamento OneDrive (apenas configuração)**
- Driver de disco preparado para Microsoft Graph. Sem disco local como fonte (D02).
- Sem upload real nesta fase.
- Aceite: configuração existe e falha de forma explícita se as credenciais faltarem.

## Bloco B — Base de domínio

**B1. Trait de entidade base**
- Trait com `deleted_at`, `excluido_por`, `excluido_em`, `motivo_exclusao` e soft delete (convenções do CLAUDE.md).
- Trait de `codigo_publico` uuid gerado na criação.
- Aceite: teste cobre soft delete e geração do uuid.

**B2. Normalização de busca**
- Função que remove acentos, maiúsculas e espaços extras. Campos pesquisáveis gravam a versão normalizada ao salvar.
- Aceite: testes para "Tomás  Ieker" → "tomas ieker".

**B3. Auditoria**
- Serviço que grava em fila (job) no banco de auditoria, com diff antes/depois.
- Eventos: criação, alteração, exclusão, login, logout, tentativa falha, aprovação, liberação de bloqueio (D14).
- Aceite: teste confirma que a gravação passa pela fila e que o banco de auditoria não aceita update nem delete para o usuário dela.

**B4. Validador de CNJ**
- Validação de 20 dígitos com dígito verificador, normalização sem máscara (D09).
- Aceite: testes com número válido, inválido e com máscara.

## Bloco C — Autenticação e usuários

**C1. Autenticação com tabela `users` nativa**
- Login, logout, recuperação de senha. Registrar login, logout e tentativa falha na auditoria (B3).
- Aceite: fluxo completo testado.

**C2. 2FA TOTP obrigatório**
- Cadastro com QR Code no primeiro login. Códigos de recuperação com hash (bcrypt).
- Opção "confiar neste navegador" com validade configurável, padrão 30 dias.
- Recuperação e alteração de senha exigem código do autenticador.
- Aceite: usuário sem 2FA configurado não acessa nenhuma rota protegida.

**C3. Seeder do administrador inicial**
- Tomas, tomas@holocron.test, perfil administrador, ativo. Senha definida por variável de ambiente, não no código.
- Aceite: seeder idempotente.

**C4. Perfis e permissões (três eixos)**
- Seis papéis: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro, Atendimento.
- Eixos: módulo, ação e registro. Módulos abertos e restritos como definidos no contexto v0.2, seção 7.1.
- Aceite: teste de matriz de permissão para cada papel em um módulo aberto e um restrito.

## Bloco D — Layout base

**D1. Layout Blade com Tailwind e Alpine**
- Paleta, tokens e raios conforme o CLAUDE.md. Sidebar preta fixa.
- Menu com 37 itens em 7 grupos, abertura e fechamento via Alpine sem reload.
- Estado inicial: 14 a 18 linhas visíveis, sem rolagem a partir de 768px de altura.
- Aceite: revisão visual contra a especificação funcional, seção 5.

**D2. Topbar com busca global e cronômetro**
- Busca global com debounce de ~300ms a partir do segundo caractere, ignorando acentos.
- Cronômetro de timesheet fixo na topbar (apenas a casca; lógica na Fase 3).
- Aceite: busca retorna resultados sem Enter.

## Bloco E — Migrações da 0.1

Criar migrações na ordem abaixo. Cada uma com `id` bigint, `codigo_publico` uuid onde aplicável, timestamps e os campos de exclusão (B1).

**E1. Clientes e partes**
- `clientes`, `partes`, `processo_parte`, `contatos` (tipo, origem, responsavel_id).

**E2. Casos e processos**
- `casos` com `cliente_id`, `processo_id` nullable, `regra_rateio_id` nullable e `situacao`.
- `processos` com `numero_cnj` único, `tribunal`, `instancia`, `classe_id`, `area_id`, `segredo_justica`, `regra_rateio_id` nullable (D09, D17, D18).
- `classes_processuais`, `areas`, `advogados_vinculados`.

**E3. Publicações e prazos**
- `publicacoes` com `fonte`, `hash_conteudo`, `processo_id` nullable, `status_vinculo` (D08 e modelo 1.0).
- `prazos` com `responsavel_id` NOT NULL e `versao`.
- `prazo_historico`.
- `feriados`.

**E4. Tarefas e audiências**
- `tarefas` com estados `pendente`, `em_andamento`, `feita`, `concluida`, `cancelada` (D06).
- `audiencias`.
- `timesheets`.

**E5. Financeiro e rateio**
- `lancamentos` com `origem`, `idempotency_key` UNIQUE, `regra_rateio_id` NOT NULL bloqueando liberação (D19).
- `regras_rateio` com `escopo` (caso, processo, area, global), `vigencia_inicio`, `vigencia_fim`.
- `regras_rateio_itens` com `beneficiario_tipo` (usuario, contato), `beneficiario_id`, `percentual`. Constraint: soma = 100.
- `lancamento_rateio` snapshot imutável com `situacao` (previsto, retido, liberado, pago) (D07, D11, D12).
- `bloqueios_honorario`, `valores_retidos` (D20, D22).

**E6. Workflow e IA**
- `workflow_regras`, `workflow_acoes`, `sugestoes_ia` (D10, D15).

**E7. Suporte**
- `solicitacoes_exclusao`, `registros_acesso`, `caso_linha_tempo`, `caixas_email`, `enderecos_email`, `caixa_usuario`, `emails_sincronizados`, `processos_monitorados`, `integracoes_coleta`.

**E8. Constraints e índices**
- Índices em campos pesquisáveis normalizados.
- Testes de constraint: CNJ único, `idempotency_key` único, soma de rateio = 100, `prazos.responsavel_id` não nulo.
- Aceite: `migrate:fresh --seed` roda sem erro e todos os testes de constraint passam.

## Bloco F — Verificação

**F1. Suíte de testes**
- Testes de feature para autenticação, 2FA, permissões, soft delete, auditoria, CNJ e normalização.
- Aceite: `php artisan test` verde.

**F2. Revisão contra os documentos**
- Conferir cada migração contra o modelo de dados revisão 1.1 e o registro de decisões v7.
- Divergências são listadas em `docs/divergencias-fase-2.md`, sem correção silenciosa.
- Aceite: lista de divergências revisada pelo administrador.

## Fora desta fase
- Páginas do menu (Fase 3).
- Integrações reais com OneDrive, Google, DataJud, Mercado Pago, WhatsApp e Webmail (Fase 4).
- Assinatura digital, Portal do Cliente e IA de leitura de publicações (próxima fase).
