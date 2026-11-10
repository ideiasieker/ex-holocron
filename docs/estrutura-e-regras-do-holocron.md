# Holocron: estrutura, regras e roteiro de instalação

Documento de referência para montar outro ambiente (outra instalação ou outro escritório). Consolida o CLAUDE.md, as decisões, a infraestrutura e o código. Não contém segredos: valores de `.env`, chaves, tokens, IPs e usuários de banco ficam fora deste arquivo.

Ordem de autoridade em caso de conflito (CLAUDE.md): `docs/decisoes-v7.md` (D01 a D25), `docs/contexto-v0.2.md`, `docs/modelo-dados-revisao-1.1.md`, `docs/especificacao-funcional-v0.1.md`. As decisões D26 em diante estão em `docs/decisoes-complementares.md`.

---

## 1. Visão e stack

- Holocron: ERP e CRM para escritório de advocacia. Primeiro cliente e instalação de referência: Djuric Advocacia.
- Laravel 13 (o CLAUDE.md cita 11+), PHP 8.3, Blade, Tailwind CSS, Alpine.js, TipTap para o editor de e-mails, Trix no editor legado.
- MySQL: banco principal por instalação e banco de auditoria remoto, compartilhado entre instalações e separado do principal. Cada registro grava o ambiente de origem (`APP_ENV`).
- Laravel Reverb para WebSocket. Fila com driver `database` e worker dedicado.
- Arquivos no OneDrive via Microsoft Graph. Sem disco local como fonte (D02). Exceções: imagens dos disparos em disco público (D62) e fotos e assinaturas em disco privado (D65).
- Integrações: Google Workspace (Calendar, Meet), DataJud, DJEN/Comunica PJe, Mercado Pago, WhatsApp e Webmail (fases 4 e 5).

## 2. Arquitetura de instalação

- **Single-tenant, N instalações.** Um repositório. Cada instalação tem seu `.env`, banco, `APP_KEY`, domínio e identidade visual.
- **Containers por ambiente:** `app` (web), `worker` (fila, `CONTAINER_ROLE=worker`) e `db` (MySQL 8.4). O scheduler roda pelo comando `schedule:run` dentro do container de aplicação.
- **Ambientes:** `dev` (branch `develop`, dados reais do escritório, com deploy automático) e `prod` (branch `main`, publicado só depois de aprovado no `dev`).
- **Fluxo de publicação:** todo desenvolvimento acontece em `develop`. Nada é escrito direto na `main` nem no servidor de produção. Depois de aprovado, a `develop` é mesclada na `main` por pull request.
- **Migração de dados do teste para a produção:** só na primeira publicação, feita a partir da `main`. Depois disso, teste e produção têm dados separados. A migração leva conteúdo, configurações e contas conectadas. Tokens do Google e do OneDrive, senhas de e-mail e segredos de 2FA são criptografados com a `APP_KEY`, e a migração os recriptografa com a chave da produção (ou usa a mesma chave).
- **Mudanças de configuração que afetam produção** (`.env`, filas, Reverb, domínio) passam pelo mesmo fluxo.
- **Infraestrutura do VPS:** Ubuntu 24.04 LTS, EasyPanel, firewall liberando só 22, 80 e 443, SSH somente por chave, fail2ban, timezone `America/Sao_Paulo`. Checklist completo em `docs/infraestrutura-vps.md`.

## 3. Convenções obrigatórias

- Chave primária `id` bigint auto-incremento. Entidades expostas em URL, integrações ou coletores também têm `codigo_publico` uuid (D01).
- IDs nunca são reaproveitados.
- Tabelas em português, snake_case, plural. Models em português, PascalCase, singular. Usar a tabela nativa `users`.
- Toda entidade tem `id`, timestamps, `deleted_at`, `excluido_por`, `excluido_em` e `motivo_exclusao`.
- `$fillable` explícito em todo model. Nunca `$guarded = []`.
- Busca ignora acentos e maiúsculas. Campos pesquisáveis são normalizados ao salvar.
- Auditoria obrigatória em criação, alteração e exclusão (com diff antes e depois), além de login, logout, tentativas falhas e aprovações (D14).
- Toda ação recarrega a página. Sem SPA. Alpine.js só para menu e interações locais.
- Sem padrão próprio de estrutura: seguir a estrutura padrão do Laravel.
- Segredos fora do repositório: `.env`. A `APP_KEY` fica fora do backup.

## 4. Mapa do código

Contagens no código atual:

| Pasta | Quantidade |
|---|---|
| `app/Models` | 86 |
| `app/Services` | 69 |
| `app/Enums` | 58 |
| `app/Http/Controllers` | 45 |
| `app/Console/Commands` | 29 |
| `database/migrations` | 149 |
| `tests/Feature` | 241 arquivos (983 testes na última execução) |

### Módulos e classes principais

| Módulo | Models | Services |
|---|---|---|
| Contatos | `Contato`, `ContatoTelefone`, `ContatoEmail`, `ContatoEndereco`, `Tratamento` | `CadastroContatos`, `BuscaPorCliente`, `UniaoDeContatos`, `LembretesClientes` |
| Atendimento | `Atendimento`, `AtendimentoProposta`, `AtendimentoRegistro`, `AtendimentoDocumento`, `Evento` | `Atendimentos`, `MeetAtendimento` |
| Processos | `Processo`, `Andamento`, `AndamentoLeitura`, `ProcessoLinhaTempo`, `ProcessoMonitorado`, `ProcessoVinculo`, `AdvogadoVinculado`, `Publicacao`, `OabMonitorada`, `ConsultaProcessualRegistro`, `Audiencia` | `Processos`, `ConsultaProcessual`, `DataJud`, `AndamentosDataJud`, `Publicacoes`, `ComunicaPje`, `ImportadorComunica`, `LinhaDoTempo`, `TextoDoAndamento` |
| Prazos e tarefas | `Prazo`, `PrazoHistorico`, `Tarefa`, `TarefaComentario`, `ListaTarefa`, `WorkflowRegra`, `WorkflowExecucao`, `WorkflowAcao`, `SugestaoIa` | `Prazos`, `Tarefas`, `FluxosDeTarefas`, `MotorWorkflow`, `Sugestoes`, `Remarcacoes` |
| Financeiro | `Lancamento`, `LancamentoRateio`, `RegraRateio`, `RegraRateioItem`, `RegraRetencao`, `BloqueioHonorario`, `ValorRetido`, `Caixa`, `TransferenciaCaixa`, `CategoriaLancamento`, `MeioPagamento`, `FormaPagamento` | `Financeiro`, `RegrasRateio`, `RegrasRetencao`, `BloqueiosHonorario`, `HonorarioExito`, `AcertoMensalHonorarios`, `GeracaoDoAcerto`, `GarantiaMensalRateio`, `ExtratoFinanceiro`, `PrevisaoDePagamentos` |
| Contratos e Gerador | `Contrato`, `ModeloDocumento`, `DocumentoGerado`, `PalavraSeguranca` | `Contratos`, `GeracaoDocumento`, `PreenchimentoDocumento`, `CarimboAssinaturas`, `TagsDocumento`, `PalavrasSeguranca` |
| Arquivos (OneDrive) | `ConexaoOneDrive`, `PastaOneDrive`, `PastaLiberada` | `OneDrive`, `PastasOneDrive`, `AcessoArquivos`, `VinculoPastasAstrea` |
| E-mail e disparos | `UsuarioEmail`, `EmailSincronizado`, `ConfiguracaoEmail`, `DisparoConfiguracao`, `DisparoModelo`, `ModeloMensagem`, `MensagemInterna`, `MensagemAnexo`, `TipoEmail`, `CaixaEmail`, `EnderecoEmail` | `Emails`, `Disparos`, `Email/*`, `GoogleWorkspace` |
| Permissões e acesso | `PermissaoPerfil`, `PermissaoUsuario`, `RegistroAcesso`, `CofreTotpConta`, `ConexaoGoogle`, `LogAuditoria` | `Permissoes`, `DoisFatores`, `CofreTotp`, `FichaDoUsuario`, `Auditoria`, `RemocaoUsuario` |
| Exclusão e restauração | `SolicitacaoExclusao`, `SolicitacaoRemarcacao` | `ExclusoesDefinitivas` |
| Importação Astrea | `ImportacaoExterna`, `RevisaoImportacao`, `IntegracaoColeta` | `ImportadorAstrea`, `CorrecoesAstrea`, `EstadoImportacaoAstrea`, `NomesDuplicados` |
| Backup e exportação | `—` | `BackupBanco`, `BancoHolocron`, `ExportacaoCompletaSistema` |
| Usuários e escritório | `User`, `Equipe`, `Area`, `Etiqueta`, `EscritorioDados`, `PreferenciaVisual`, `UsuarioOab` | `BuscaGlobal`, `IndiceDeHistorico` |

### Enums de regra de negócio

`Perfil` (seis papéis), `Modulo` (módulos de permissão), `NivelAcesso`, `AcaoPermissao`, `SituacaoProcesso`, `EtapaProcesso`, `SituacaoCaso`, `SituacaoPrazo`, `TipoPrazo`, `SituacaoTarefa`, `PrioridadeTarefa`, `SituacaoLancamento`, `TipoLancamento`, `TipoHonorario`, `FormaCobranca`, `EscopoRegraRateio`, `TipoBeneficiario`, `MotivoBloqueio`, `SituacaoRateio`, `ResultadoAtendimento`, `ModalidadeAtendimento`, `SituacaoPublicacao`, `FontePublicacao`, `GatilhoWorkflow`, `OrigemSugestao`, `DirecaoEmail`, `MostrarEtiquetaEm`.

## 5. Menu e permissões

Os itens vêm de `App\Support\Menu`. Cada item tem chave `menu.<grupo>-<item>`, aplicada pelo middleware `ExigirItemDoMenu`.

- **Grupo Início:** Agenda, Contatos, Mensagens, Tarefas, Notificações.
- **Grupo Documentos:** Arquivos, Gerador, Modelos, Criador de Peças (em preparação), Jurisprudência (em preparação), Inteligência Artificial (em preparação).
- **Grupo Processos:** Atendimento, Clientes, Processos, Publicações, Prazos e Audiências.
- **Grupo Financeiro:** Honorários, Lançamentos, Livro Caixa, Meus pagamentos, Recibos.
- **Grupo Relatórios:** relatórios e nomes duplicados.
- **Grupo Configurações:** Usuários, Permissões, Authenticator, Listas, Integrações, Fluxos, Financeiro, Escritório, Aparência, Importação do Astrea.

Permissões em três eixos: módulo, ação e registro. Ordem de decisão: exceção do usuário, depois a matriz do perfil, depois o padrão. Habilidades no formato `modulo.acao` (ex.: `financeiro.acessar`). O administrador passa por `Gate::before`.

## 6. Regras de negócio

### 6.1 Exclusão e restauração
- Exclusão é soft delete. Hard delete só com aprovação do administrador, via `solicitacoes_exclusao`.
- Restauração só pelo administrador, com o mesmo ID.

### 6.2 Rateio (D11 a D19, D52, D64)
- Beneficiário é um usuário ou um contato externo (quem fez a indicação).
- Escopos: caso, processo, área ou global. Não existem escopos cliente ou usuário.
- Caso e processo usam a mesma regra. O caso herda a regra ao virar processo. Processo que nasce direto recebe seleção do administrador.
- Não há precedência automática. A regra é escolhida em campo próprio, e o administrador é notificado ao criar caso ou processo.
- Pagamentos e rateios ficam bloqueados enquanto não houver regra selecionada.
- O resultado é congelado em `lancamento_rateio`. Mudança de regra só afeta lançamentos futuros.
- Rateio incide sobre o valor recebido (D64), quando informado. Centavos seguem D52.

### 6.3 Bloqueio de honorários (D20 a D25, D46)
- Tarefa ou prazo em atraso gera notificação ao administrador e bloqueia os honorários do usuário até liberação manual.
- O bloqueio vale só para honorários. Salário não é afetado (D21).
- Honorários bloqueados são acumulados em `valores_retidos` e pagos na liberação.
- O usuário é notificado com o valor retido e os processos em atraso. O administrador recebe o valor a pagar quando não há mais pendências.
- O administrador tem painel com total devido por usuário e situação de bloqueio.

### 6.4 E-mail e mensagens (D26 a D28, D60, D61, D62)
- Administrador vê qualquer e-mail ou mensagem, com registro na auditoria.
- Cada outro usuário vê apenas os próprios e-mails, pelo alias cadastrado.
- Mensagens internas e e-mails podem ser vinculados a processo. A sugestão automática por número CNJ nunca é aplicada sem confirmação.
- Enviados é gravado pelo próprio sistema. Recebidos e Enviados são agrupados por conversa.
- Acesso ao Holocron usa e-mail de acesso, trocado só pelo administrador. O e-mail de comunicação é o principal do usuário (D60).
- Resumos automáticos: 07h (manhã) e 18h (fim do dia), duas vezes por dia. Não há disparo por evento.
- Disparos usam editor WYSIWYG com cabeçalhos, imagens, separadores e formatos. O HTML é sanitizado por lista permitida.

### 6.5 Tarefas e prazos
- Estados gravados em tarefas: `pendente`, `feita`, `concluida` (D06, revisado em 03/11/2026). Atrasada é calculada: pendente com data passada.
- Feita é marcada pelo responsável e conferida por Advogado Principal ou Administrador, que conclui. Ao concluir, o sistema pergunta se deve criar a próxima tarefa do mesmo processo.
- Reabrir tarefa concluída (D44).
- Tarefas automáticas vêm de workflow regrado, executado por worker de fila (D10). IA pode sugerir, mas um humano confirma. IA nunca cria prazo sozinha (D15).
- Prazo pode ter um ou mais responsáveis (`prazo_responsaveis`). Recálculo gera nova versão em `prazo_historico` (D08) e nunca sobrescreve.
- Estados do prazo são editáveis (D43). Margem de dois dias úteis na sugestão de prazo (D48).
- Aviso de prazo e audiência (D55).

### 6.6 Processos
- Número CNJ de 20 dígitos, normalizado e único (D09). Partes pessoas jurídicas são identificadas por CNPJ.
- Publicação sem processo e tipos de prazo (D42).
- Publicações de processo restrito e OABs monitoradas (D54).
- Consulta processual: uma única tela (individual ou em lote). Processo não cadastrado oferece só a ação "Cadastrar processo". Processo já cadastrado mostra "Já cadastrado".
- Vínculo com o DataJud: cada processo pode ser vinculado ou desvinculado. Vinculado, a consulta de andamentos roda automaticamente. Na lista e na ficha, o vínculo aparece como ícone de wi-fi, verde quando vinculado e cinza quando não. Publicações do DJEN que chegam para um processo vinculado entram na linha do tempo.

### 6.7 Atendimento
- Atendimento nasce de um evento da agenda ou direto. Data de referência: `realizado_em`, depois a data do evento, depois a criação.
- Proposta é única e versionada. Guarda forma de pagamento (`FormaPagamento`) e percentual de êxito quando a forma tem êxito (D63).
- Ficha em abas: Resumo e resultado, Proposta financeira, Documentos e contratos, Registros, Tarefas.
- Cadastro não repete documentos, registro, proposta e tarefa: esses ficam nas abas após salvar.
- Aceite da proposta abre o caso, com o principal como cliente.

### 6.8 Gerador de contratos e procurações
- Fluxo único: escolhe o atendimento (cliente, valor, forma, poderes e cláusulas preenchem na hora), escolhe contrato ou procuração e o modelo, gera a prévia e confirma.
- Prévia guardada no próprio contrato (`previa_*`), não na sessão.
- Parcelas: entrada, quantidade, valor e dia fixo de vencimento (`dia_vencimento`). Sem dia fixo, a data é a da assinatura mais um mês por parcela.
- Documentos gerados ficam por conta do atendimento.
- Assinaturas de testemunhas e do advogado são PNG transparentes em disco privado, sobrepostas automaticamente ao PDF (D65, modo `pdf`).
- Nomes: "Contrato de Prestação de Serviços Advocatícios - {código da pasta} - dd.mm.aaaa" e "Procuração - ...".
- Contrato gerado sem assinatura há mais de 7 dias avisa Atendimento e Administrador, uma vez por contrato.

### 6.9 Arquivos (OneDrive)
- Pastas por cliente: principal e, para áreas com `cria_pastas_documentos`, as subpastas Documentos, Financeiro, Contratos e Tarefas. Nomes exatos.
- Antes de criar uma subpasta, confere se ela já existe no OneDrive (`filhoPorNome`) e só cria se faltar.
- Áreas com a flag: N - NOVOS e CR - CRIMINAL por padrão. Novas áreas seguem a regra, desligada por padrão.
- Nunca apagar arquivo no OneDrive sem aprovação (D58).
- Compartilhar pastas e arquivos pelo Holocron (D59). Quem vê o quê segue D60.
- Visualização online dos arquivos, mesmo sem permissão de edição.

### 6.10 Financeiro: meio e forma (D63, D64)
- Meio é a conta ou carteira onde o dinheiro entra (`MeioPagamento`). Forma é como o cliente paga (`FormaPagamento`, tipo `FormaCobranca`).
- Valor recebido pode diferir do valor do lançamento, e o rateio usa o valor recebido.
- Parcelamento não aceita valor recebido na mesma operação.

### 6.11 Permissões por item e por usuário (D61)
- Cada item do menu tem linha própria na tela de permissões.
- Por usuário, é possível remover ou liberar um item ou uma ação, sobre a matriz do perfil.
- Matriz inicial por perfil em D35.

### 6.12 Acesso e 2FA (D29 a D34, D63)
- 2FA TOTP obrigatório por padrão. O administrador pode dispensar ou zerar o 2FA de um usuário, com motivo e auditoria (D33).
- Códigos de recuperação com hash.
- Recuperação de senha só pelo link do e-mail. O login seguinte exige 2FA (D34).
- Regra de senha (D29), limite de tentativas (D30), usuário inativo (D31).
- Cofre de códigos TOTP de sistemas de terceiros (D63).

### 6.13 Cadastro e listas
- Contato é cadastro único (D37). Três caminhos a partir do contato (D39).
- Listas auxiliares editáveis em Configurações (D38, D41).
- Etiquetas: editor em lista de seleção, filtro em todas as áreas, etiqueta automática "Recebida" para lançamentos recebidos.
- Nome de empresa como digitado (D53).

### 6.14 Importação do Astrea (D62)
- Importação por lote, com revisão de duplicados (`NomesDuplicados`) e correções (`CorrecoesAstrea`).
- Associação de pastas do OneDrive a clientes em lote, idempotente.

## 7. Identidade visual

- Sem preto na interface, exceto em textos (D36).
- Sidebar fixa em areia `#E5E5DF`. Tela de entrada no mesmo areia.
- Acento `#A8A254` só para preenchimento. Texto oliva usa `#8A8444` ou `#6F6A32`. Nunca `#A8A254` puro como cor de texto.
- Cards com raio 14 px. Pills do menu com raio 9 px. Cards e painéis sem borda dura.
- Listas em tabela: cabeçalho com colunas, linha separadora abaixo do cabeçalho e uma linha entre cada item, com destaque ao passar o mouse. Bordas fora das tabelas só na topbar e no menu.
- Fonte padrão de 14 px. Textos relativos ao padrão usam `1rem` mais ou menos os pixels pedidos. Tamanho menor só quando o usuário pedir para um lugar específico, com comentário no código.
- Tokens completos em `docs/contexto-v0.2.docx`, seção 4.

## 8. Rotinas agendadas

| Horário | Comando | Função |
|---|---|---|
| 02:00 | `backup:executar` | Backup do banco |
| 06:00 | `financeiro:gerar-acerto` | Acerto mensal de honorários |
| 07:00 | `honorarios:verificar-atrasos` | Bloqueios por atraso |
| 07:00 | `prazos:avisar-vencimentos` | Aviso de prazos |
| 07:00 | `contratos:avisar-assinaturas` | Contratos sem assinatura há 7 dias |
| 07:00 | `emails:resumo manha` | Resumo da manhã |
| 18:00 | `emails:resumo fim-do-dia` | Resumo do fim do dia |
| A cada hora | `atendimentos:avisar-gravacoes` | Gravação pendente |
| Contínuo | `emails:sincronizar`, `datajud:consultar-processos`, coletas de publicação, `clientes:lembretes`, `financeiro:extratos`, `financeiro:fechar-garantia` | Sincronizações e rotinas de fundo |

Worker de fila (`queue:work`) com `--max-time=3600` e reinício automático. Reverb para WebSocket.

## 9. O que é específico da Djuric (trocar em outra instalação)

- Áreas N - NOVOS e CR - CRIMINAL e a regra de pastas.
- Caixas e comissões de Pablo e Tomás; rateio da Criminal (ver `docs/` e a memória do projeto).
- Modelos de contrato e procuração, palavras de segurança, testemunhas padrão.
- Nomes e textos em 10 arquivos: `FinanceiroController`, `Caixa`, `BancoHolocron`, `PastasOneDrive`, `layouts/app`, `layouts/convidado`, `configuracoes/onedrive`, `financeiro/honorarios`, `financeiro/livro-caixa` e a migração de caixas.
- Identidade visual e nome do escritório em `EscritorioDados`.

## 10. Variáveis de ambiente (nomes, sem valores)

Grupos do `.env`:
- Aplicação: `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS`.
- Log: `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL`.
- Banco principal: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- Banco de auditoria: `AUDITORIA_DB_DRIVER`, `AUDITORIA_DB_HOST`, `AUDITORIA_DB_PORT`, `AUDITORIA_DB_DATABASE`, `AUDITORIA_DB_USERNAME`, `AUDITORIA_DB_PASSWORD`.
- Sessão: `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`.
- Acesso: `ADMIN_SENHA_INICIAL`, `AUTH_CONFIAR_NAVEGADOR_DIAS`, `AUTH_DOIS_FATORES_EMISSOR`.
- WebSocket: `BROADCAST_CONNECTION`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`, `REVERB_PUBLIC_HOST`, `REVERB_PUBLIC_PORT`, `REVERB_PUBLIC_SCHEME`.
- Arquivos: `FILESYSTEM_DISK`, `ONEDRIVE_TENANT_ID`, `ONEDRIVE_CLIENT_ID`, `ONEDRIVE_CLIENT_SECRET`, `ONEDRIVE_DRIVE_ID`, `ONEDRIVE_ROOT`.
- Filas e cache: `QUEUE_CONNECTION`, `CACHE_STORE`, `REDIS_*`, `MEMCACHED_HOST`.
- E-mail: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Armazenamento S3 (se usado): `AWS_*`.

Segredos (`APP_KEY`, senhas, client secrets, tokens) ficam só no `.env` ou no painel do EasyPanel, nunca no repositório nem no chat.

## 11. Roteiro para criar um novo ambiente

1. **Servidor:** VPS Ubuntu LTS com firewall (22, 80, 443), SSH por chave, fail2ban, timezone, e usuário de deploy sem root. Seguir `docs/infraestrutura-vps.md`.
2. **Painel e containers:** criar o projeto no EasyPanel com serviços `app`, `worker` e `db`, apontando para a branch de publicação.
3. **Domínio:** subdomínio de um nível, com certificado. Para o WebSocket, subdomínio próprio (`*-ws`).
4. **`.env`:** preencher pela lista da seção 10. Gerar `APP_KEY` nova. Nunca reutilizar a `APP_KEY` de outra instalação, salvo na migração de dados.
5. **Banco:** criar o banco principal. O banco de auditoria é compartilhado, com usuário que só insere (sem UPDATE e DELETE).
6. **Migrações e seed:** `php artisan migrate --force`. Seeders: papéis, matriz de permissões (D35), formas e meios de pagamento, modelos de documento (sem dados reais), etiquetas, áreas.
7. **Administrador:** criar pelo `ADMIN_SENHA_INICIAL` e obrigar troca de senha e 2FA no primeiro acesso.
8. **Identidade:** nome, logotipo e cores em `EscritorioDados` e Aparência.
9. **Integrações:** registrar o app no Microsoft Entra (OneDrive), conectar a conta, configurar Google Workspace, DataJud e e-mail.
10. **Armazenamento:** `php artisan storage:link` (imagens dos disparos e assinaturas). Pastas do OneDrive por área.
11. **Worker e scheduler:** worker de fila em container próprio; `schedule:run` a cada minuto.
12. **Reverb:** subir o servidor WebSocket e validar `*-ws`.
13. **Verificação:** rodar a suíte (`php artisan test`), `php artisan holocron:validar-producao` (somente leitura) e um fluxo completo: cliente, processo, atendimento, contrato, lançamento e recebimento.

## 12. Divergências conhecidas

- O CLAUDE.md cita Laravel 11+; o código está em Laravel 13.
- Não há decisão D32 na lista de `decisoes-complementares.md`. Confirmar nos docx antes de citar.
- Teste pré-existente falhando: `ConversaoCasosEmProcessosTest` (usa a situação `SituacaoProcesso::Suspenso`, removida).
- `ContratoTelasTest`, `ContratoSemProcessoTest` e outros foram ajustados ao fluxo único do Gerador; confirmar nos próximos ciclos.
