# Estado da sessão de 06 e 07/11/2026

Plano aprovado em 06/11 (18 etapas), registrado em `docs/decisoes-complementares.md` (D64 a D79). Este arquivo registra o que já foi feito e o que ficou pendente.

## Feito (no `develop`, enviado ao GitHub)

- **Etapa 1 (entradas e troca de etapa):** menu da ficha com "Transformar em processo" (CNJ opcional) e "Transformar em caso". Sem coluna nova (a data do protocolo é `processos.data_distribuicao`). Commit `05645f7`.
- **Etapa 2 (atendimento com vários casos):** migração `processos.atendimento_id` (copia o vínculo antigo); aceite com lista de casos (objeto, área, tarefa inicial opcional); "Abrir outro caso" e "Associar processo existente" (por CNJ ou código) na ficha do atendimento. Commits `75735ab`, `9a5c815`.
- **Etapa 3 (linha do tempo):** `App\Services\LinhaDoTempo` é o ponto único de gravação. Entram: aceite, caso aberto, transformações, tarefa inicial, evento da agenda, distribuição. A ficha do processo mostra esses itens. Commit `1c91485`.
- **Etapa 4 (DataJud e DJEN):** job `SincronizarProcessoDataJud` roda ao informar o CNJ; com a data de distribuição, busca o DJEN desde essa data. Capa do DataJud sobrescreve os campos, sem pendência (D69). Commit `c7e92a3`.
- **Etapa 5 (parcial, contrato sem processo):** `contratos.atendimento_id` (migração autorizada); cadastro de contrato sem processo; tela preenche valores pela última proposta do atendimento; assinatura sem processo lança no Financeiro ligado ao contato. Estas mudanças entraram no commit `4ae10c0` de outra sessão (ver nota abaixo).

Nota: a sessão de sugestão de prazos commitou com `git add` amplo e incluiu as mudanças da etapa 5. O código está no histórico. A partir daqui, cada etapa é commitada com arquivos explícitos.

## Pendências

**Etapa 5 (contratos)**
- Ao vincular um processo a um contrato, os lançamentos pendentes (não pagos) sem processo devem receber o processo. Ainda não implementado.
- Mostrar os contratos do atendimento na ficha do atendimento.
- Conferir se `GeracaoDocumento` ainda exige processo ao gerar o documento.

**Etapa 2 (atendimento)**
- Migração para remover `atendimentos.processo_id` (numa publicação seguinte, com autorização).
- O botão antigo "Transformar em processo" (`AtendimentoFichaController::criarProcesso`) e o fluxo "converter" (`AtendimentoController::converter`) ainda usam o vínculo antigo. Migrar para o novo.

**Etapa 3 (histórico)**
- Eventos de atendimento que ainda não têm processo (antes do aceite) não aparecem no histórico. Decidir onde registrá-los.

**Etapa 4 (DataJud e DJEN)**
- Pendências antigas de capa (anteriores a 07/11) continuam resolvíveis pela tela, mas não são mais criadas.
- Sem data de distribuição, o DJEN continua usando a janela padrão de 2 dias.

**Agente de sugestão de prazos (contagem de prazos)**
- Correção no código já publicada (`82ec272`): `app/Services/SugestorPrazo.php` chamava `prazos()` no lugar de `prazo()` (linha 78).
- No dev, o erro `Call to undefined method App\Models\Publicacao::prazos()` persistiu por cache. Limpar no dev: `php artisan view:clear && php artisan config:clear && php artisan cache:clear && php artisan clear-compiled && composer dumpautoload`. Se persistir, capturar o stack trace completo.
- Os 6 testes de `PublicacaoSugestaoTest` falham na suíte completa com "no such table: users" (SQLite em memória). Ver se a migração de feriados (`tribunal_para_feriados`) está incluída nas migrações de teste.
- Verificação funcional no dev ainda não feita: sugestão lateral, sugestão em Tratar, "Usar sugestão" e "Confirmar e criar prazo".
- Regras do agente: margem de segurança de -2 dias úteis; cache de feriados com TTL de 7 dias; faturamento do escritório (percentual com mínimo) ainda precisa ser confirmado antes de modelar.

**Etapas não iniciadas (6 a 18)**
- 6: Astrea, situação Encerrado para inativos e etapa dos processos importados (regra decidida em 06/11).
- 7: registrar D18, D39, D40 e o modelo de dados como Caso etapa.
- 8: contatos, responsáveis da empresa (coluna `contato_empresa.responsavel`, precisa de autorização).
- 9: movimentação processual, uma linha por movimentação, lido por usuário (tabela de leituras, precisa de autorização).
- 10: foto do contato (coluna `contatos.foto_caminho`, precisa de autorização).
- 11: notificações, lida sai do sino.
- 12: Authenticator, auditoria de copiar e compartilhar, relatório, IP real na auditoria (ajuste de proxies confiáveis).
- 13: mensagens, Cco, aliases desativados sem alias, foto e última mensagem (inclusive no float). Cco pode precisar de coluna (autorização).
- 14: filtro Caso ou Processo na lista de processos.
- 15: importações isoladas de usuários e e-mail, com teste automático.
- 16: menu Configurações sem lista de abas.
- 17: Relatórios só para Advogado Principal e Administrador (padrão da matriz).
- 18: Aparência em preto e cinza (remover temas e cores por item). Tabelas e blocos com borda fina e títulos em maiúsculas e negrito ainda não aplicados em todas as telas.

## Regras para continuar
- Migração só com "sim" explícito por tabela ou coluna.
- Commit local por padrão; envio ao GitHub só quando o administrador pedir (o envio dispara a atualização do teste).
- Commitar só os arquivos da etapa (`git add` explícito).
- Perguntas ao administrador com múltipla escolha.

## Recibo e Nota fiscal (Financeiro) — pendente de detalhes

- **Feito (`389e847`):** itens **Recibos** e **Nota fiscal** no menu Financeiro. Recibos lista os lançamentos pagos e abre uma página de recibo imprimível, só para lançamento pago. Nota fiscal é só o item do menu, sem tela (página "em construção").
- **A fornecer pelo administrador:** o modelo do recibo, em **.docx**.
- **Requisitos (07/11/2026):**
  - O recibo é montado a partir do modelo, com campos do cliente, do processo e do lançamento com baixa (pagamento).
  - O modelo usa papel timbrado como fundo da página.
  - A assinatura entra como imagem PNG sobreposta.
  - Os detalhes (campos, posição da assinatura, formato final) serão ajustados depois, com o modelo em mãos.
- **Conferir quando o modelo chegar:** onde guardar o modelo e o PNG da assinatura (OneDrive, como os modelos de contrato, ou configuração do escritório); reaproveitar `GeracaoDocumento` e `TagsDocumento`; saída em .docx, .pdf ou ambos; quem pode emitir.
- **Nota fiscal:** integração com emissão de nota fiscal fica para uma fase futura.

## Pendências acrescentadas em 07/11/2026
- **Agente de sugestão de prazos:** validar no dev (sugestão lateral e em Tratar, criar prazo) e confirmar a correção `prazos()` para `prazo()`.
- **Gerador de contrato:** cadastro sem processo, vínculo com atendimento e preenchimento pela proposta; geração do documento a partir do modelo.
- **Gerador de procuração:** mesmo fluxo do contrato, com o modelo de procuração.
- **Gerador de recibo:** modelo .docx com papel timbrado de fundo, campos do cliente, do processo e do lançamento com baixa, e assinatura em PNG sobreposta.
- **Gerador de hipossuficiência:** declaração a partir do modelo a definir, com campos do cliente e do processo.
- **Publicações duplicadas:** a mesma publicação aparece mais de uma vez em alguns casos. Investigar a origem (coleta por processo e importação) e impedir a duplicação.

## Atualização de fim de sessão (07/11/2026, noite)

**Publicado no `develop` (último commit `3d93532`), com deploy automático no `dev`, que respondeu 200.**
- Polo removido: coluna `processo_contato.polo`, enum, componentes e rota. Lado do cliente na audiência vem da qualificação (`Qualificacao::NOMES_PASSIVOS`).
- Rateio: linha "Responsável do processo" (sem usuário fixo); parte sem responsável fica pendente e avisa o administrador; campo Papel removido.
- Colunas removidas: tema e personalização (`preferencias_visuais.cores`, `escritorio_dados.*`) e `regras_rateio_itens.papel`.
- Prazos (etapa 23): vários responsáveis no cadastro e na remarcação; histórico guarda a lista (`prazo_historico.responsaveis_ids`); remarcação pedida leva a lista; aviso de vencimento a todos.
- Responsável do contato em lista (`contato_responsaveis`, com carga inicial do campo antigo).
- Mensagens: Cco no envio (`emails_sincronizados.copias_ocultas`).
- Consulta processual: resultado do lote aparece abaixo do formulário, na própria tela.
- Menu Financeiro em ordem alfabética; topbar acima dos painéis de filtro; mensagens de status só pelo layout; abas de Financeiro e Disparos lembram a aba ativa.
- Astrea: "criado por" de audiências vem de "Quem criou".
- Testes: `PublicacaoSugestaoTest` corrigido (6 passam).

**Pendente (ordem sugerida)**
1. Consulta processual: modo de busca por tribunal/órgão no formulário, no estilo do Astrea. Depende da tela do Astrea (prints ou Chrome conectado).
2. Etapa 22: confirmar no painel do `dev` que a migração que apaga `processo_contato.polo` rodou.
3. Etapa 23: exibir a lista completa de responsáveis na ficha do contato (hoje mostra o de compatibilidade).
4. Etapa 13: Cco nas respostas de e-mail.
5. Etapa 9: Início, movimentação processual (uma linha por movimentação, texto completo, lightbox e leitura por usuário). Anotada pelo administrador.
6. Etapas 8, 10, 11, 12: responsáveis da empresa; foto do contato; notificação lida sai do sino; relatório do Authenticator, cópia do código auditada e IP real.
7. Etapas 15, 17, 6, 7, 21, 5 e 4: importações isoladas; Relatórios só para Advogado Principal e Administrador; situações do Astrea; documentos (D18, D39, D40); retenção a partir de 01/01/2027; agente de prazos; remoção de `atendimentos.processo_id` depois de migrar o botão antigo.
8. Visual (etapa 18): conferência dos blocos e títulos no `dev`.
9. Testes: `ModeloDocumentoTelaTest` falha desde antes destas mudanças (causa não identificada); `AgendaLightboxTest` é instável na suíte completa.
10. Pedidos do administrador: comentários de tarefa com linha separadora; anexar arquivos do OneDrive em tarefas; cor no botão "Escolher arquivo".

**Depende do administrador**
- Modelo do recibo em .docx (etapa 19).
- Respostas sobre WhatsApp Web (etapa 20): onde aparecem, textos e registro.
- Alias e servidor de "E-mails do sistema" (Integrações).
- Tela do Astrea para a consulta processual (prints, ou Chrome conectado).
