# Arquivos (Documentos › Arquivos)

Especificação para recriar o módulo Arquivos do Holocron. Fonte: código atual, decisões D02, D58, D60 e especificação 8.1, 8.3 e 8.6.

## 1. Objetivo
Navegar nos arquivos do escritório guardados no OneDrive, na pasta do cliente ou do processo, e:
- abrir no Office Online;
- baixar;
- ver versões anteriores;
- enviar arquivos direto ao OneDrive;
- criar, mover, copiar e renomear pastas e arquivos;
- compartilhar por link ou convite.

## 2. Princípios (decisões)
- **D02:** o OneDrive é a única fonte dos arquivos. Não existe cópia local como fonte.
- **Ninguém exclui pelo sistema.** Enviar um arquivo com o mesmo nome sobrescreve, e o OneDrive guarda a versão anterior. Versões ficam acessíveis na tela.
- **Auditoria:** cada sobrescrita e cada compartilhamento são registrados.
- **D58:** no `dev`, o acesso ao OneDrive é só de leitura (`ONEDRIVE_SOMENTE_LEITURA=true`). Na produção, o acesso é de escrita, com um segredo próprio no Entra ID.

## 3. Permissão
- Módulo `documentos` (rota com `can:documentos.acessar`).
- Quem entra no módulo: Administrador, Advogado Principal, Advogado, Estagiário, Financeiro e Atendimento (matriz D35). Quem não está nessa lista não vê o menu.

## 4. Quem vê o quê (D60)
- **Administrador e Advogado Principal:** veem toda a raiz do OneDrive.
- **Demais usuários:** veem
  - a pasta do cliente de cada processo em que estão associados (automático); e
  - as pastas que o administrador liberou no cadastro deles.
- Pastas de processo restrito que o usuário não pode ver ficam escondidas para ele (núcleo D-66).
- Toda pasta pedida precisa estar dentro da pasta do cliente ou do processo escolhido, ou da raiz (para Administrador e Advogado Principal). Caminho fora disso é recusado.
- Acessos a registros protegidos são registrados (`RegistrosAcesso`).

## 5. Estrutura de pastas no OneDrive (especificação 8.3; D-18, D-58, D-71)
```
raiz/
  PROCESSOS/
    "CR - CRIMINAL"/                      (pasta da área, pelo prefixo da área)
      "CR001 - NOME DO CLIENTE"/          (pasta do cliente)
        Documentos/
        Financeiro/
        "CR001.1 - número do processo"/   (pasta do processo)
          Documentos/
```
- A numeração (prefixo + sequência, ex.: `CR001`) fica em `sequencias_pasta`, com trava: dois cadastros ao mesmo tempo não recebem o mesmo número.
- Se a pasta já existe com o mesmo nome, ela é reaproveitada. Nunca duplicar.
- Pastas adicionais de um cliente ou processo ficam em `pastas_onedrive`. Uma delas é a **atual** (para onde vão os novos envios). As demais ficam associadas.
- O administrador pode associar ou desassociar pastas e trocar a pasta atual.

## 6. Telas e ações

### 6.1 Navegação (`GET /arquivos`)
- Mostra o conteúdo da pasta atual, com caminho (migalhas) e a lista de itens.
- Filtros por entidade: cliente (`contato`) ou processo (`processo`), pelo código público.
- Menu lateral de pastas (`GET /arquivos/pastas`) e troca de pasta.

### 6.2 Abrir (`GET /arquivos/abrir`)
- Abre o arquivo no Office Online (visualização ou edição, conforme o tipo).

### 6.3 Baixar (`GET /arquivos/baixar`)
- Baixa o arquivo. Usa a URL de download do OneDrive.

### 6.4 Versões (`GET /arquivos/versoes`)
- Lista as versões anteriores do arquivo, com data e autor.

### 6.5 Enviar (`POST /arquivos/envio`, `POST /arquivos/envio/concluido`)
- O navegador pede uma sessão de upload ao sistema (`/envio`), que devolve a URL da sessão no OneDrive.
- O navegador envia o arquivo diretamente ao OneDrive, em partes.
- Ao terminar, o navegador avisa o sistema (`/envio/concluido`), que registra o envio.
- Mesmo nome: sobrescreve, e a versão anterior fica no OneDrive.

### 6.6 Pastas
- Criar pasta (`POST /arquivos/pasta` e `POST /arquivos/nova-pasta`).
- Renomear (`POST /arquivos/renomear`).
- Mover um item (`POST /arquivos/mover`) ou vários (`POST /arquivos/mover-lote`).
- Copiar vários (`POST /arquivos/copiar-lote`).
- Todas as ações conferem se o destino está dentro da pasta permitida ao usuário e são registradas na auditoria.

### 6.7 Compartilhar (`GET /arquivos/compartilhar`, `POST /arquivos/compartilhar`)
- Cria link (com escopo e tipo) ou convite por e-mail, com papel de leitura ou edição.
- Lista os compartilhamentos ativos e permite desativar (`POST /arquivos/compartilhar/desativar`).
- Cada criação e desativação é registrada na auditoria.

### 6.8 Associar pastas (administrador)
- `POST /arquivos/associar`: associa uma pasta do OneDrive a um cliente ou processo.
- `POST /arquivos/associadas/{pasta}/atual`: torna a pasta a atual.
- `DELETE /arquivos/associadas/{pasta}`: desassocia.

## 7. Modelos de dados
- `pastas_onedrive`: pasta do OneDrive associada a um cliente ou processo (id do item no OneDrive, nome, atual ou não).
- `sequencias_pasta`: numeração por área, com trava.
- `pastas_liberadas`: pastas que o administrador liberou para um usuário.
- `conexoes_onedrive`: conta conectada (raiz, tokens criptografados com `APP_KEY`).
- Auditoria: `logs_auditoria` (ações de mover, renomear, excluir, compartilhar e sobrescrever).

## 8. Serviços principais
- `OneDrive`: fala com o Microsoft Graph (listar, buscar, criar pasta, mover, copiar, renomear, criar link, convidar, versões, sessão de upload, download).
- `PastasOneDrive`: cria e reaproveita as pastas do cliente e do processo.
- `AcessoArquivos`: decide quem vê o quê (regras da seção 4).
- `RegistrosAcesso`: confere a permissão e registra o acesso.
- `AnexosDaTarefa`: anexos de tarefas (pasta `Tarefa {id}/Anexos`), reaproveita o mesmo OneDrive.

## 9. Regras de segurança
- Nenhum arquivo é excluído pelo sistema.
- Todo caminho pedido é validado contra a pasta do usuário.
- Tokens do OneDrive ficam criptografados com `APP_KEY`, e a chave nunca vai para o repositório.
- Compartilhamentos ficam auditados e podem ser desativados.

## 10. Ambientes
- `dev`: somente leitura (`ONEDRIVE_SOMENTE_LEITURA=true`). Pode navegar, baixar e abrir; não envia nem altera no OneDrive.
- `prod`: leitura e escrita, com segredo próprio do Entra ID (`ONEDRIVE_CLIENT_ID`, `ONEDRIVE_TENANT_ID`, `ONEDRIVE_CLIENT_SECRET`).


## NOVAS REGRAS ##
**Especificação — Explorer de Arquivos SharePoint integrado ao CRM**

_Contrato de UI e de integração para implementação em Laravel_

Data: 07/11/2026

# Introdução

Este documento é um contrato de implementação. Descreve um explorer de arquivos no padrão visual OneDrive/SharePoint, que espelha uma biblioteca SharePoint via Microsoft Graph API e permite vincular arquivos a entidades de um CRM (contatos, negócios, empresas) por relação polimórfica. O sistema já existe em Laravel com autenticação de usuários própria e uma conta Microsoft configurada. O escopo aqui é o explorer, não o CRM.

**Regra fundamental: o backend Laravel mantém um ÍNDICE LOCAL dos metadados; o SharePoint é a fonte da verdade do binário. Toda listagem e busca consultam o índice local. Somente download, preview e alteração de permissão chamam o Graph.**

# PARTE 1 — CONTRATO DE UI/UX

## 1.1 Princípios visuais

- Design language Fluent 2 (Microsoft). Fundo neutro #faf9f8. Superfícies brancas.
- Cor de acento: #0f6cbd. Hover de acento: #115ea3. Fundo de seleção: #e5f1fb (azul muito claro).
- Texto primário #242424, secundário #605e5c, terciário #8a8886.
- Separadores 1px #edebe9. Sombras muito suaves (0 2px 8px rgba(0,0,0,0.08) para painéis flutuantes).
- Raios: 4px em controles, 6px em cards/menus, 8px em painéis flutuantes, 999px em pílulas.
- Tipografia: Segoe UI, system-ui, sans-serif. Pesos 400 (regular) e 600 (semibold). Base 14px, metadados 12px, títulos de seção 11px em caixa alta com letter-spacing.
- Densidade compacta, linhas de tabela com 40-44px de altura.
- Transições de 150-250ms com easing suave. Sem animações chamativas.
- Foco visível obrigatório: outline 2px #0f6cbd com offset 2px.

## 1.2 Estrutura de layout

Aplicação full-screen sem scroll de página. Scroll apenas em áreas internas (lista, sidebar, painel de detalhes). Regiões: topbar (48px), barra de ferramentas contextual (44px), sidebar esquerda (260px, colapsável), área principal, painel de detalhes direito (340px, abrível), central de transferências (flutuante).

## 1.3 Topbar

- Esquerda: ícone waffle (grade 3x3) + nome "Arquivos", separados por divisor.
- Centro: busca global, largura ~420px, cantos arredondados, ícone de lupa, placeholder "Pesquisar em todos os arquivos". Dropdown adjacente com modo de busca: "Nome" / "Conteúdo" (busca full-text).
- Direita: botão primário "Novo" em split-button (parte principal + chevron separado por divisor) com dropdown; ícone de configurações.
- IMPORTANTE: NÃO exibir avatar, nome ou e-mail da conta logada na topbar. A identificação da sessão não aparece na interface. Avatares de AUTORES de arquivo (coluna Modificado, painel de detalhes, timeline) permanecem.

## 1.4 Dropdown "Novo" e dropdown "Carregar"

Ambos os pontos de entrada devem chamar a MESMA função de enfileiramento, produzindo comportamento idêntico.

- Itens do dropdown "Novo": Carregar arquivos (atalho Ctrl+U) · Carregar pasta · divisor · Criar pasta · divisor · Documento do Word · Planilha do Excel · Apresentação do PowerPoint (com ícones de tipo coloridos).
- O botão "Carregar" (fantasma, ícone cloud-arrow-up) fica na barra de ferramentas contextual ao lado de "Compartilhar" e abre os mesmos itens de upload.
- Comportamento do menu: fecha ao clicar fora, ao pressionar Esc e após a escolha. aria-expanded correto. Estados de hover e foco visíveis.

## 1.5 Sidebar esquerda

- Navegação rápida: Meus arquivos · Compartilhados comigo · Recentes · Favoritos · Lixeira.
- Título de seção em caixa alta pequena: "BIBLIOTECAS".
- Árvore hierárquica do SharePoint: site "CRM Djuric" com bibliotecas "Clientes", "Contratos", "Financeiro", "Marketing". Itens expandíveis com chevron. Indentação progressiva.
- Item ativo: fundo #e5f1fb + barra de acento de 3px na lateral esquerda.
- Rodapé: indicador de armazenamento com barra de progresso e texto "34,2 GB de 1 TB usados" + link "Gerenciar".
- Botão de hambúrguer para colapsar.

## 1.6 Barra de ferramentas contextual

- Breadcrumb à esquerda: "Arquivos > CRM Djuric > Contratos > 2026", último item em negrito, ícone de pasta no início. Cada segmento clicável.
- Direita: toggle visualização (grade/lista, ícones, o ativo destacado) · ordenação "Nome" com dropdown (Nome, Modificado, Tamanho, Tipo) · botão de filtro · botão fantasma "Carregar" · botão outline "Compartilhar".

## 1.7 Modo lista (padrão)

Colunas, nesta ordem: checkbox mestre · Nome (com seta de ordenação) · Vinculado a · Modificado · Tamanho · Compartilhamento · ações (...).

- Pastas aparecem primeiro, com ícone de pasta azul e tamanho "—".
- Coluna "Vinculado a": chips compactos e coloridos indicando a entidade do CRM. Exemplos: chip azul "Negócio: Método Engenharia"; chip verde "Contato: Luciana Prado"; chip roxo "Empresa: Grupo Soma". Quando não vinculado, exibir "—" e revelar botão "+ Vincular" apenas no hover da linha.
- Coluna "Compartilhamento": ícone + rótulo. Privado (cadeado) · "N pessoas" (ícone de pessoas) · "Link externo" (ícone de link).
- Coluna "Modificado": data relativa quando recente ("Hoje, 14:32", "Ontem, 09:15") ou absoluta ("03/11/2026"), acompanhada de avatar pequeno do autor.
- Hover de linha: fundo sutil #f3f2f1. Linha selecionada: checkbox marcado + fundo #e5f1fb.
- Ícones de tipo com cor: PDF vermelho #d13438 · DOCX azul #2b579a · XLSX verde #217346 · PPTX laranja #d24726 · pasta azul #0f6cbd.

## 1.8 Modo grade

Cards com thumbnail grande, nome truncado, data de modificação e indicador de compartilhamento. Mesma seleção por checkbox (aparece no hover ou quando selecionado). Toggle preserva a seleção ativa.

## 1.9 Multi-select e barra de ações flutuante

Seleção por checkbox de linha ou checkbox mestre. Com 1+ itens selecionados, exibir pílula escura fixa na parte inferior central: texto "N itens selecionados" + botões com ícone e rótulo "Baixar", "Mover", "Compartilhar", "Excluir" (este em vermelho) + "×" para limpar seleção.

## 1.10 Painel de detalhes (340px)

Abre ao clicar em uma linha ou no ícone de informação. Estrutura:

- Preview: thumbnail do documento com badge "Pré-visualização Office" e botão "Abrir". Para formatos Office, o preview vem do Graph (ver Parte 2).
- Metadados em lista chave-valor: Tipo, Tamanho, Modificado, Modificado por (avatar + nome), Criado, Caminho, Versão, ID SharePoint (hash curto).
- Seção "Vinculado no CRM": chips das entidades vinculadas + botão "+ Vincular".
- Seção "Compartilhamento": lista de pessoas com avatar, nome, permissão ("Pode editar" / "Pode visualizar") e dropdown para alterar. Botão "Gerenciar acesso".
- Seção "Atividade": timeline compacta com ícone, texto e timestamp. Exemplos: "Ana Djuric compartilhou com 3 pessoas · 2 h", "João Silva baixou o arquivo · 5 h", "Arquivo vinculado ao Negócio Método Engenharia · Ontem", "Versão v3 criada · 03/11".

## 1.11 Upload — pontos de entrada e área de drop

Três vias, todas convergindo para a mesma fila:

- Dropdown "Novo" → Carregar arquivos / Carregar pasta.
- Botão "Carregar" na barra contextual → mesmos itens.
- Área de drop: ao arrastar arquivos sobre a área principal, exibir overlay com borda tracejada azul animada, fundo azul translúcido e texto "Solte para carregar em {caminho atual}". O overlay desaparece ao sair da área.

## 1.12 Central de transferências

Painel flutuante no canto inferior direito, largura ~380px, raio 8px, sombra média.

- Cabeçalho: título dinâmico ("Enviando 3 itens" / "2 concluídos, 1 com erro" / "Tudo enviado"), barra de progresso AGREGADA abaixo, botões "−" (minimizar para pílula com anel de progresso e contador) e "×" (fechar, habilitado apenas quando não há itens ativos).
- Lista rolável de itens (máx. ~280px de altura). Cada item: ícone de tipo, nome truncado, caminho de destino em cinza pequeno, estado textual, barra individual com cor por estado (azul = enviando, verde = concluído, vermelho = erro, cinza = aguardando/pausado) e, no hover, ações "Pausar/Retomar", "Tentar novamente" (só em erro), "Cancelar" e "×".
- Rodapé: "Mostrar itens concluídos" (toggle) e "Limpar concluídos".
- Fechar o painel NÃO cancela uploads ativos; exibir toast "Uploads continuam em segundo plano".
- aria-live no cabeçalho para anunciar mudanças de estado.

## 1.13 Regras da fila de upload

- Máximo de 2 uploads simultâneos; os demais ficam em "Aguardando" e entram automaticamente.
- Ordem de exibição na lista: enviando → aguardando → erro → concluídos.
- Progresso proporcional ao tamanho do arquivo, com MB transferido e estimativa de tempo restante que atualiza.
- Arquivos acima de 4 MB exibem detalhe "Fatia X de N" ao lado do progresso (upload em partes).

## 1.14 Estados de erro de upload

Cada erro exibe mensagem + texto de apoio acionável em cinza pequeno.

- Conflito de nome: "Erro: já existe um arquivo com este nome" com ações inline "Substituir", "Manter ambos", "Cancelar".
- Sessão expirada: falha em ~65% do progresso; "Tentar novamente" deve REASSUMIR do offset já enviado, não reiniciar.
- Nome inválido (caractere proibido): falha imediata, "Nome de arquivo inválido".
- Falha de rede: "Conexão interrompida" com retry.

## 1.15 Modal de conflito

Modal central (não toast). Ícone de alerta, título "Este arquivo já existe", nome do arquivo.

Comparação lado a lado: card "Versão existente" (data de modificação, tamanho, autor) versus card "Nova versão" (data de hoje, tamanho).

- Botões: "Substituir" (primário), "Manter ambos" (outline, renomeia para "nome (2).ext"), "Cancelar" (texto).
- Checkbox "Aplicar a todos os conflitos restantes".

## 1.16 Upload de pasta

Antes de iniciar, modal de confirmação com a árvore de pastas que será criada (árvore compacta com chevrons), contagem total de arquivos e tamanho total estimado. Aviso: "As pastas serão criadas automaticamente e os arquivos enviados na estrutura original." Botões "Cancelar" / "Carregar N arquivos".

Na central, itens de pasta exibem "Criando pasta…" antes dos arquivos, respeitando a hierarquia (pasta pai antes dos filhos).

## 1.17 Feedback após upload concluído

A linha nova entra na listagem com animação de destaque: fundo azul esmaecendo por ~2,5s e badge temporário "Novo". Preenche ícone correto, tamanho formatado, "Modificado: Agora", avatar do autor, e coluna "Vinculado a" com "—" e "+ Vincular" no hover.

## 1.18 Toasts

Notificações no rodapé/centro inferior, fundo branco, barra de acento azul à esquerda, botão "×", auto-dismiss em 5s. Exemplos: "Contrato - Método Engenharia - 2026.pdf carregado", "Pasta Contratos 2024 carregada com 12 arquivos".

## 1.19 Menu de contexto

Clique com botão direito em uma linha abre menu posicionado no cursor: Abrir · Baixar · Compartilhar · Mover · Renomear · Excluir. Fecha com Esc ou clique fora.

## 1.20 Lista de estados que DEVEM existir na implementação

- \[ \] vazio (pasta sem arquivos)
- \[ \] carregando (skeleton)
- \[ \] erro de carregamento
- \[ \] sem permissão
- \[ \] busca sem resultados
- \[ \] upload em andamento
- \[ \] upload com erro
- \[ \] upload concluído
- \[ \] conflito de nome
- \[ \] conexão perdida
- \[ \] item na lixeira
- \[ \] arquivo somente leitura

# PARTE 2 — CONTRATO TÉCNICO

## 2.1 Contexto do projeto existente

Laravel já instalado no VPS, com autenticação de usuários própria e uma conta Microsoft configurada no Entra ID (Azure AD). O explorer integra-se ao CRM existente por relação polimórfica, permitindo anexar arquivos a contatos, negócios e empresas.

## 2.2 Arquitetura: índice híbrido (decisão obrigatória)

O Laravel mantém um índice local dos metadados. Justificativa: listagem e busca instantâneas, busca full-text viável, logs ricos, e independência de latência/throttling do Graph. O binário permanece no SharePoint.

Fluxo: sincronização via delta do Graph → gravação no índice → UI lê o índice → download/preview/permissão chamam o Graph sob demanda.

## 2.3 Escopos e autenticação

- OAuth 2.0 Authorization Code com offline_access (sem refresh token a aplicação quebra em ~1 hora).
- Escopos necessários: Sites.ReadWrite.All (obrigatório para SharePoint; Files.ReadWrite.All sozinho NÃO cobre bibliotecas de site), User.Read, offline_access.
- Refresh token armazenado com cast encrypted do Laravel.
- Concorrência: dois requests não podem renovar o token ao mesmo tempo. Usar lock (Cache::lock) por usuário ao redor da renovação.
- Renovação proativa: renovar quando faltar menos de ~120s para expirar. Em caso de resposta 401, invalidar cache e renovar uma vez antes de falhar.

## 2.4 Descoberta do site e da biblioteca

Sequência obrigatória, pois no SharePoint o driveId não vem de /me/drive:

- GET /sites/{hostname}:/sites/{path} — resolve o site. Alternativa por ID: GET /sites/{siteId}.
- GET /sites/{siteId}/drives — lista as bibliotecas (document libraries) do site.
- Guardar siteId e driveId (libraryId). IMPORTANTE: o mesmo item pode ter IDs diferentes em bibliotecas diferentes; a chave única deve considerar o par (driveId, itemId).

## 2.5 Endpoints do Graph

| **Operação**                     | **Método e caminho**                                                                                         | **Observação**                                |
| -------------------------------- | ------------------------------------------------------------------------------------------------------------ | --------------------------------------------- |
| Listar raiz                      | GET /drives/{driveId}/root/children                                                                          | Paginar com @odata.nextLink.                  |
| Listar pasta                     | GET /drives/{driveId}/items/{itemId}/children                                                                | Paginar.                                      |
| Metadados de item                | GET /drives/{driveId}/items/{itemId}                                                                         | expand=permissions quando necessário.         |
| Caminho por path                 | GET /drives/{driveId}/root:/{path}                                                                           | Resolução por caminho.                        |
| Delta inicial                    | GET /drives/{driveId}/root/delta                                                                             | Sem token; paginar até @odata.deltaLink.      |
| Delta incremental                | GET do deltaLink recebido anteriormente                                                                      | Persistir novo deltaLink.                     |
| Download (arquivo pequeno)       | GET /drives/{driveId}/items/{itemId}/content                                                                 | Redirect 302 para CDN.                        |
| URL pré-autenticada              | campo @microsoft.graph.downloadUrl no item                                                                   | Expira (~1h); não persistir indefinidamente.  |
| Criar pasta                      | POST /drives/{driveId}/items/{parentId}/children com folder: {}                                              | Body: {name, folder:{}}.                      |
| Upload simples (até 4 MB)        | PUT /drives/{driveId}/items/{parentId}:/{filename}:/content                                                  | Binário direto.                               |
| Upload em sessão (acima de 4 MB) | POST /drives/{driveId}/items/{parentId}:/{filename}:/createUploadSession e depois PUT na uploadUrl em fatias | Ver 2.7.                                      |
| Preview Office                   | POST /drives/{driveId}/items/{itemId}/preview                                                                | Retorna URL de iframe do Office Online.       |
| Criar link de compartilhamento   | POST /drives/{driveId}/items/{itemId}/createLink                                                             | scope: view/edit.                             |
| Convidar pessoas                 | POST /drives/{driveId}/items/{itemId}/invite                                                                 | Recipients + roles.                           |
| Listar permissões                | GET /drives/{driveId}/items/{itemId}/permissions                                                             | Base para item_permissions.                   |
| Remover permissão                | DELETE /drives/{driveId}/items/{itemId}/permissions/{permId}                                                 | Revogar acesso.                               |
| Criar assinatura (webhook)       | POST /subscriptions                                                                                          | Requer endpoint público com validationToken.  |
| Renovar/estender assinatura      | PATCH /subscriptions/{id}                                                                                    | Assinaturas de drive expiram em horas.        |
| Excluir / mover                  | DELETE /drives/{driveId}/items/{itemId} (lixeira) ou PATCH com parentReference                               | Exclusão vai para a lixeira.                  |
| Buscar                           | GET /drives/{driveId}/root/search(q='{termo}')                                                               | Limitado; busca principal usa o índice local. |

## 2.6 Delta e sincronização

- Primeira execução: GET /drives/{driveId}/root/delta sem token, paginando por @odata.nextLink até obter @odata.deltaLink. Persistir o deltaLink em tabela de estado (drive_sync_state).
- Execuções seguintes: GET do deltaLink salvo. Paginar novamente até novo deltaLink e persistir.
- Itens removidos chegam com chave "deleted": aplicar tombstone (soft delete lógico) em vez de excluir a linha, para não quebrar vínculos do CRM com anexos históricos.
- Nunca fazer full scan repetido; o delta é a via. Use subscriptions/webhooks para reduzir latência, com atenção: assinaturas de drive expiram (algumas horas) e exigem endpoint público que valide validationToken na criação.
- Job em fila, agendado a cada 5-10 minutos. Nunca síncrono no request HTTP.

## 2.7 Upload em sessão — regras detalhadas

- Limite de 4 MB para upload simples. Acima disso, criar upload session.
- Fatias de 10 MB (múltiplo de 320 KiB é obrigatório no protocolo). Cada PUT usa header Content-Range com o intervalo.
- A sessão expira (tipicamente ~15 minutos, variável). Em expiração, o retry DEVE retomar a partir do último byte confirmado, nunca reiniciar do zero. Reiniciar transforma um arquivo de 200 MB em 400 MB de tráfego.
- Resposta 202 Accepted indica fatia aceita, com nextExpectedRanges no corpo — usar esse valor para continuar.
- Conflito de nome: parâmetro @microsoft.graph.conflictBehavior com valores rename | replace | fail. Mapear o modal de conflito da UI para esse parâmetro; o checkbox "aplicar a todos" pode ser honrado por sessão de envio.
- Upload de pasta: criar a hierarquia primeiro (POST children com folder para cada nível), depois enviar arquivos. Não existe endpoint único de upload de pasta.

## 2.8 Throttling e resiliência

- O Graph/SharePoint retorna 429 e por vezes 503 com header Retry-After. O backoff deve respeitar o valor do Retry-After LITERALMENTE, não um exponencial genérico.
- Implementar retry com fila (jobs com tries e backoff), logging de falhas e dead-letter.
- Concorrência de upload limitada (sugerido 2 simultâneos) para não provocar throttling.
- Timeouts explícitos nas chamadas; retries apenas para erros transitórios (429, 500, 502, 503, 504), nunca para 400/401/403/404.

## 2.9 Modelo de dados (Laravel)

Tabela drive_sites: id, site_id (Graph), drive_id (libraryId), display_name, hostname, web_url, library_name, created_at, updated_at. Unique em (site_id, drive_id).

Tabela drive_items: id, site_id (FK), drive_id, item_id, parent_item_id (nullable, indexado), name, path (materializado, indexado), type enum ('folder','file'), mime_type nullable, size unsignedBigInteger default 0, quickxor_hash nullable (hash do Graph para dedupe), download_url nullable, download_url_expires_at nullable, remote_created_at, remote_modified_at, etag nullable, created_by_name nullable, created_by_id nullable, last_modified_by_name nullable, last_modified_by_id nullable, is_deleted boolean default false (tombstone), deleted_remote_at nullable. Unique composto em (drive_id, item_id). Índices em (drive_id, parent_item_id), path e name.

Vínculo com o CRM: nullableMorphs('attachable') na tabela de vínculo (ou na própria drive_items se o vínculo for 1:1). Recomendar tabela separada item_links para permitir o mesmo arquivo vinculado a múltiplas entidades: id, drive_item_id (FK), attachable_type, attachable_id, created_by, timestamps. Unique em (drive_item_id, attachable_type, attachable_id).

Tabela item_permissions: id, drive_item_id (FK), graph_permission_id, grantee_type ('user','group','link','anonymous'), grantee_name, grantee_email nullable, role ('read','write','owner'), is_inherited boolean, created_at, updated_at. Sincronizada junto com o delta ou sob demanda.

Tabela activity_logs: id, drive_item_id (FK nullable), user_id, action (enum: upload, download, share, unshare, move, rename, delete, restore, link, unlink, view), metadata json nullable, ip nullable, created_at. Indexado por drive_item_id e created_at.

Tabela drive_sync_state: id, drive_id unique, delta_link text nullable, last_run_at, last_status ('success','error','running'), last_error text nullable, items_processed integer default 0.

## 2.10 Controle de acesso por usuário (OBRIGATÓRIO)

Cada usuário vê apenas o que tem acesso, conforme regras do sistema. A filtragem NÃO deve ser feita chamando o Graph na listagem — deve ser resolvida no índice local.

- Sincronizar permissions junto com o delta e manter item_permissions atualizada.
- Toda query de listagem e busca aplica filtro por permissão do usuário autenticado (join em item_permissions considerando usuário, grupos e permissões herdadas da biblioteca).
- Guardar também owner_id (createdBy/lastModifiedBy) para regras adicionais.
- Aplicar uma Policy do Laravel (DriveItemPolicy::view) como segunda camada, garantindo que nenhum endpoint devolva item sem permissão mesmo com manipulação de parâmetros.
- O Graph continua sendo a fonte da verdade: se houver divergência, prevalece o Graph; revalidar permissões em acesso direto a item.

## 2.11 Busca full-text

- Metadados: se o banco for PostgreSQL, criar coluna gerada search_vector tsvector, combinando name com peso A e path com peso B, usando configuração 'portuguese', com índice GIN. Se MySQL, usar FULLTEXT com ngram ou índice equivalente.
- Conteúdo: extração de texto em job separado (PDF e DOCX), gravando em coluna search_content ou tabela dedicada com índice. Nunca no request do usuário.
- A busca do Graph (root/search) deve ser usada apenas como complemento, nunca como caminho principal.

## 2.12 Preview Office

Não renderizar DOCX/XLSX/PPTX no servidor. Usar POST /drives/{driveId}/items/{itemId}/preview para obter a URL de incorporação do Office Online e exibi-la em iframe. Imagens e PDFs podem usar a URL de download pré-autenticada diretamente. Atenção: a URL de preview também expira — gerar sob demanda, nunca persistir.

## 2.13 Contrato de API interna (Laravel)

Endpoints sugeridos, todos atrás de autenticação e autorização, prefixo /api/drive:

| **Endpoint**                                              | **Função**                                                                                               |
| --------------------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| GET /api/drive/browse?parent_id=&path=&sort=&dir=&search= | Lista itens (índice local, filtrado por permissão), com cursor de paginação.                             |
| GET /api/drive/items/{id}                                 | Metadados completos + vínculos + permissões + atividade recente.                                         |
| POST /api/drive/folders                                   | Cria pasta (parent_id, name).                                                                            |
| POST /api/drive/uploads/init                              | Inicia upload: retorna upload_id e modo (simple \| session), validando nome e conflito.                  |
| PUT /api/drive/uploads/{uploadId}/chunk                   | Recebe fatia, devolve offset confirmado e progresso.                                                     |
| POST /api/drive/uploads/{uploadId}/complete               | Finaliza, cria/atualiza drive_item, registra activity_log.                                               |
| DELETE /api/drive/uploads/{uploadId}                      | Cancela upload.                                                                                          |
| GET /api/drive/items/{id}/download                        | Redireciona para URL pré-autenticada do Graph, após checar permissão; registra download no activity_log. |
| GET /api/drive/items/{id}/preview                         | Devolve URL de embed do Office Online.                                                                   |
| POST /api/drive/items/{id}/share                          | Cria link ou convida pessoas.                                                                            |
| DELETE /api/drive/items/{id}/permissions/{permId}         | Remove acesso.                                                                                           |
| POST /api/drive/items/{id}/links                          | Vincula a entidade do CRM (attachable_type, attachable_id).                                              |
| DELETE /api/drive/links/{id}                              | Desvincula.                                                                                              |
| PATCH /api/drive/items/{id}                               | Renomear ou mover.                                                                                       |
| DELETE /api/drive/items/{id}                              | Mover para lixeira.                                                                                      |

Formato de resposta: JSON consistente, com envelope data e meta de paginação. Erros com código estável e mensagem legível.

## 2.14 Estrutura sugerida de classes (Laravel)

- App\\Services\\Graph\\GraphClientFactory — resolve token por usuário, com lock de renovação.
- App\\Services\\Graph\\SiteResolver — resolve siteId e driveId a partir do hostname/path.
- App\\Services\\Graph\\DriveItemService — leitura, metadados, download, preview.
- App\\Services\\Graph\\UploadService — upload simples, sessão, fatias, retomada.
- App\\Services\\Graph\\PermissionService — invite, createLink, list, revoke.
- App\\Services\\Graph\\ThrottleGuard — interpreta 429/503 e Retry-After, aplica backoff.
- App\\Jobs\\SyncDriveDelta — job agendado de sincronização.
- App\\Jobs\\ExtractDocumentText — extração de texto para busca full-text.
- App\\Jobs\\ProcessUploadChunk — processamento assíncrono de fatias.
- App\\Policies\\DriveItemPolicy — autorização view/update/delete/share.
- App\\Models\\DriveItem, DriveSite, ItemPermission, ItemLink, ActivityLog, DriveSyncState.

## 2.15 Ordem de implementação recomendada (faseada)

Fase 1 — Fundação: registrar app no Entra ID com Sites.ReadWrite.All; implementar GraphClientFactory com refresh token e lock; resolver site e drive; comando artisan que lista bibliotecas (validação da conexão).

Fase 2 — Índice: migrations; job de delta com full scan inicial e deltaLink; upsert e tombstones; sincronização de permissions.

Fase 3 — Leitura: endpoint de browse lendo o índice com filtro de permissão; endpoint de item; download via redirect; preview via Office Online.

Fase 4 — Escrita: criar pasta; upload simples; upload em sessão com fatias e retomada; conflito de nome; upload de pasta com criação de hierarquia.

Fase 5 — Compartilhamento e vínculos: createLink, invite, revoke; vínculo polimórfico com o CRM; activity_logs em todas as ações.

Fase 6 — Busca e polimento: full-text de metadados; extração de conteúdo; estados de erro e vazio na UI; acessibilidade; telemetria.

## 2.16 Armadilhas conhecidas

- \[ \] Assumir que Files.ReadWrite.All cobre SharePoint: não cobre. Usar Sites.ReadWrite.All.
- \[ \] Usar /me/drive em SharePoint: errado. Resolver site e drive.
- \[ \] Colisão de item_id entre bibliotecas diferentes: usar par (driveId, itemId).
- \[ \] Reiniciar upload em sessão expirada em vez de retomar pelo offset.
- \[ \] Exceder 4 MB no upload simples.
- \[ \] Fatias fora de múltiplo de 320 KiB.
- \[ \] Persistir downloadUrl indefinidamente: expira em ~1h.
- \[ \] Ignorar Retry-After em 429 e provocar bloqueio maior.
- \[ \] Sincronizar de forma síncrona no request do usuário.
- \[ \] Excluir linha do índice quando o item é removido, quebrando vínculos históricos do CRM.
- \[ \] Filtrar permissão consultando o Graph a cada listagem, destruindo a performance.
- \[ \] Renderizar Office no servidor.

## 2.17 Critérios de aceite

- \[ \] Listagem de qualquer pasta carrega em menos de 300ms com o índice local, sem chamar o Graph.
- \[ \] Busca por nome retorna em menos de 200ms.
- \[ \] Um usuário sem permissão não recebe o item em nenhum endpoint, mesmo manipulando parâmetros.
- \[ \] Arquivo de 50 MB é enviado com fatias, interrompido e retomado com sucesso a partir do offset.
- \[ \] Conflito de nome oferece substituir, manter ambos e cancelar, respeitando "aplicar a todos".
- \[ \] Upload de pasta reproduz a estrutura de diretórios original no SharePoint.
- \[ \] Item removido no SharePoint permanece no índice como tombstone e o vínculo no CRM continua rastreável.
- \[ \] 429 do Graph é tratado respeitando Retry-After, sem perda de dados.
- \[ \] Preview de PDF, DOCX, XLSX e PPTX funciona via embed, sem renderização no servidor.
- \[ \] Toda ação relevante registra entrada em activity_logs com usuário, ação e timestamp.
- \[ \] Nenhuma tela exibe avatar ou identificação da conta logada na topbar.

# Encerramento

Este documento é autocontido. A Parte 1 define o comportamento visual exigido; a Parte 2 define as regras de integração que sustentam esse comportamento. A implementação está correta quando os Critérios de Aceite (2.17) forem todos verificáveis e a lista de estados da interface (1.20) existir de fato na aplicação.

## 11. Novas regras (decisões de 07/11/2026)

Especificação "Explorer de Arquivos SharePoint integrado ao CRM" avaliada contra o Holocron. Cada item abaixo está marcado como **aceito**, **ajustado** ou **fora do escopo**.

### 11.1 Decisões sobre conflitos
| # | Ponto da especificação | Decisão | Situação |
|---|---|---|---|
| 1 | Botão "Excluir" e lixeira | Usuário do Holocron não exclui arquivos. Não existe lixeira na tela nem ação de excluir. | Aceito, com exceção: nada de lixeira |
| 2 | Índice local de metadados | Todas as informações ficam só no SharePoint ou OneDrive Business. Não há índice nem cópia local. | Ajustado: a listagem consulta o Graph direto |
| 3 | Mudança visual | Só o módulo Arquivos (Gerenciador de Arquivos) muda. Nenhum outro módulo é alterado. | Aceito, escopo limitado |
| 4 | SharePoint ou OneDrive | Usa SharePoint ou OneDrive Business, como já está configurado. | Aceito (sem mudança) |
| 5 | Vínculo com "negócios", contatos e empresas do CRM | Fora de escopo, por decisão do administrador. | Fora do escopo |
| 6 | Permissão Microsoft | Usa a permissão que já existe hoje (`Files.ReadWrite`, `offline_access`, `User.Read`). Não pede `Sites.ReadWrite.All`. | Aceito, com risco abaixo |

### 11.2 Substituição do Arquivos atual
- O módulo novo substitui o Arquivos atual. A troca é testada antes de ser definitiva.
- O menu, as rotas e as permissões de Documentos continuam valendo.

### 11.3 Visual (escopo deste módulo)
- Paleta azul da especificação (#0f6cbd e tons relacionados) vale **somente** para o Gerenciador de Arquivos.
- Os demais módulos continuam em preto e cinza.
- Itens de visual que não exigem regra de negócio: layout em três regiões, painel de detalhes, central de transferências, barra de ações com seleção múltipla, modo grade e lista, arrastar e soltar e menu de contexto.

### 11.4 Consequências técnicas
- **Sem índice local**, a listagem não cumpre o critério de 300 ms sem consultar o Graph. Qualquer cache precisa ser temporário, sem guardar conteúdo nem metadados em tabela.
- **Busca:** a busca principal passa a ser a do Graph, por nome. A busca por conteúdo fica fora desta etapa, porque exigiria indexar o texto dos arquivos.
- **Permissões:** com `Files.ReadWrite`, o acesso segue o que o usuário conectado enxerga. Se algum site ou biblioteca do SharePoint não aparecer, a causa mais provável é esse escopo. Se acontecer, a decisão volta para você.

### 11.5 Teste de substituição
Antes de trocar o Arquivos atual, checar no `dev`:
1. Listar pastas de cliente e processo, sem chamar o Graph mais de uma vez por tela.
2. Abrir, baixar e ver versões de um arquivo.
3. Enviar arquivo pequeno e arquivo acima de 4 MB, com retomada.
4. Conflito de nome: substituir, manter ambos ou cancelar.
5. Mover, copiar e renomear, sem excluir nada.
6. Confirmar que a lixeira não aparece e que nenhuma ação exclui arquivo.

## 12. Status de implementação (08/11/2026)

Registro do que está no `develop` (último commit: `e7f16d2`). Ambiente de teste: `dev`.

### Feito
- **Quem vê o quê (4):** usuário sem permissão de administrador vê só as pastas em que é responsável ou que foram liberadas. Pasta-pai que contém outras entradas (ex.: "N - Novos") não libera as irmãs; aparece só como caminho até as entradas.
- **Associação de pastas por código:** comando `arquivos:associar-pastas` (verifica sem gravar; `--aplicar` grava). Aplicado no `dev`: 295 clientes com código, todos certos, sem erros. A importação do Astrea chama a mesma regra ao final.
- **Lista:** filtro por tipo, mensagem "nenhum item encontrado", coluna Compartilhamento (Privado, N pessoas, Link externo, carregada em lotes pelo `$batch` do Graph).
- **Painel de detalhes (1.10):** pessoas com acesso e atividade (ações registradas no arquivo ou pasta, com o nome do item).
- **Rodapé de armazenamento:** espaço usado da conta, dentro do painel de pastas.
- **Envio:** central de transferências, conflito de nome, fila, retomada do ponto em que parou (sessão do OneDrive mantida entre tentativas), barra de progresso, aviso de conexão perdida, erro de rede marcado no item.
- **Upload de pasta (1.16):** botão "Enviar pasta" e arrastar pasta para a tela abrem o modal com a árvore; as subpastas são criadas e a estrutura original é mantida.
- **Esqueleto (1.20):** ao trocar de pasta.
- **Layout:** modo grade e rodapé ficam dentro da coluna da lista, ao lado do painel.

### Pendente
- **Arquivo de 0 byte:** o envio em partes não aceita arquivo vazio (erro 400). Pasta arrastada já é tratada; arquivo vazio de verdade ainda não.
- **Erro "Pasta ou arquivo não encontrado" (404):** ainda sem causa confirmada. A pasta de teste existe; a pasta "23.10" não foi criada no local esperado.
- **Esqueleto na primeira abertura da página:** a lista vem do servidor; só cobre a troca de pasta.
- **Permissões do Graph:** a coluna Compartilhamento e o painel de pessoas dependem de o Graph liberar a leitura de permissões no `dev`. Não testado com dados reais de compartilhamento.
- **Testes:** `tests/Feature/OneDriveTest.php` (22 testes) passa. Não há teste automatizado para o envio no navegador, nem para retomada, modal de pasta e arrastar.

### Decisões que continuam valendo
- Sem exclusão e sem lixeira pelo Holocron.
- Sem índice local: a listagem consulta o OneDrive.
- Sem "Vinculado a" (CRM), sem Meus arquivos, Compartilhados, Recentes e Favoritos (decisões de 07/11/2026).
- Busca por conteúdo fica fora desta etapa.
