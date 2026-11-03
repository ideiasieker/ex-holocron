# Estado do Holocron em 2026-11-03

Registro do que foi decidido, feito e está pendente nesta sessão. Serve para retomar o trabalho sem perder o contexto.

## Como trabalhar com o usuário

- Desenvolver na `develop` e publicar (push) só quando ele pedir. "Atualiza o VPS" significa push para `develop`.
- Quando ele descreve uma tela em partes, implementar só a parte descrita e aguardar a próxima. Não antecipar.
- Migrações e novas colunas: só com autorização explícita.
- Sempre que houver dúvida sobre o que fazer, perguntar antes.
- Textos em português do Brasil. Fonte nunca menor que 16 px.
- Não colocar senha, token ou credencial no chat nem no repositório.

## Publicado no `develop` (último commit: `b5c04e8`)

- Etapas do processo: Fazer, Em andamento e Concluído, com motivo de conclusão.
- Migração que converte casos em processos na etapa Fazer, sem apagar as tabelas de casos.
- Área do processo opcional em importados, obrigatória em novo cadastro.
- Atendimentos: filtros Buscar, Responsável, Resultado e De–Até; colunas ordenáveis; botões Gerar contrato, Gerar procuração e Transformar em processo (Fazer), na mesma linha.
- Compromissos em aberto na tela de Atendimentos; cancelar evento exige motivo; registrar atendimento a partir do compromisso.
- Ordenação por coluna em tarefas, notificações, livro-caixa, mensagens e agenda.
- Títulos dos formulários em janela (lightbox): Nova Tarefa, Novo Evento e Nova Audiência.
- Correção do importador Astrea: o job registra erro quando a fila o declara falho, em vez de deixar "em andamento".

## Local, ainda não publicado

1. **Tabela de inventário:** `AreasHolocron` agora inclui `processo_linha_tempo`. Os testes de banco passam (21 de 21).
2. **Migração `2026_11_03_090000`:** adiciona `contato_id` e `motivo_cancelamento` em `eventos`. Autorizada. Já usada no código de compromissos em aberto, que está publicado em `360a3f3`.
3. **Migração `2026_11_03_100000`:** cria `processo_linha_tempo` e copia o histórico dos casos para o processo ligado a cada caso. Autorizada. Teste passa.
4. **Modelo `ProcessoLinhaTempo`** e relação `Processo::linhaDoTempo()`.
5. **Tela de Processos (em andamento):**
   - Cabeçalho: título à esquerda; Exportar e Novo processo à direita (slot `direita` do layout).
   - Barra de busca: seta do filtro avançado, busca, etiquetas, status (Todos, Ativos, Encerrados) e o botão "Consultar nos tribunais" ao lado do status.
   - Status: Ativos = etapa diferente de Concluído; Encerrados = etapa Concluído.
   - Filtro avançado, primeira linha: Movimentação (Última movimentação, Sem movimentação, Cadastrados, Distribuídos, Encerrados) e Período (Hoje, 7, 30, 90 dias, Definir com De–Até). À direita: Buscar por (Responsável, Cliente, Equipe) e campo de busca.
   - Filtro avançado, segunda linha: Grau (1º Grau, 2º Grau, Superior, Supremo, Todos), Só meus importantes e Só meus favoritos.
   - Linha de baixo: "Exibindo X–Y de Z processos" e paginação, ao lado do botão Imprimir.
   - Tabela com 7 colunas: seleção em lote, favorito (estrela), consulta automática (estado do monitoramento DataJud), processo (nome da ação, número que copia ao clicar, etiquetas), cliente e pasta (ficha e pasta abrem em lightbox), ação/foro (órgão julgador e tribunal) e última movimentação (data e descrição do último andamento). Todas as colunas ordenam em crescente e decrescente.
6. **Enum `InstanciaProcesso`:** novo caso `Supremo` (valor `supremo`). Não exige migração, porque a coluna é texto.

## Pendências conhecidas

- **Dois testes falhando** (`ProcessoListaTest::test_ordena_pelas_colunas_nas_duas_direcoes` e `ProcessoVinculosListaTest::test_lista_mostra_quantos_recursos_e_apensos_o_principal_tem`). A causa provável é a tabela nova: a coluna de restrições e a contagem de vínculos saíram, e o teste de ordenação espera colunas antigas. Precisam ser ajustados antes de publicar.
- **Vínculos na lista:** a contagem de recursos, desdobramentos e apensos, e o selo de segredo de justiça/acesso restrito, estavam na coluna "Restrições", que saiu da tabela. Não está claro se o usuário quer mantê-los. Perguntar.
- **Ação/Foro:** usei órgão julgador e tribunal como "conforme capa". Confirmar com o usuário.
- **Última movimentação:** usa só os andamentos (DataJud, consulta ou lançamento manual). Ainda não usa publicações. Confirmar.
- **Consulta automática:** a coluna só mostra o estado. Não há ação para ligar ou pausar a partir da lista. Perguntar se quer esse botão.
- **Ações em lote:** a coluna de seleção existe, mas as ações em lote ainda não foram definidas pelo usuário.
- **Filtros da barra antiga** (tipo, situação, etapa, criado por, responsável, área, vínculo): saíram da barra e ainda não têm lugar definido. Virão quando o usuário descrever o resto da tela.
- **Movimentações da linha do tempo:** aguarda três respostas do usuário: (1) quais fatos entram além das movimentações, (2) se os andamentos antigos são copiados, (3) como tratar o DataJud para não duplicar.
- **Remoção de Casos:** o usuário confirmou que o histórico vai para o processo. Falta remover os vínculos com Casos das telas, do menu, dos serviços e das rotas (cerca de 40 arquivos). Só depois, remover o modelo.
- **Filtro avançado, semântica:** assumi que "Encerrados" usa a data de atualização no período, e que "Cadastrados" usa a data de cadastro. Confirmar.
- **Janela de atualização durante importação:** cada deploy reinicia o worker e pode interromper uma importação em andamento.

## Dados do servidor de teste (`holocron-dev`)

- Código em `b5c04e8` após o último envio.
- Migrações de processo (`2026_11_02_120000` e `120100`) aplicadas.
- Estado da importação Astrea liberado manualmente (estava "em andamento" sem job rodando).

## Testes

- Última suíte completa verde: 734 de 734, antes das mudanças da tela de Processos.
- Depois disso, os testes de processos foram rodados (112), com 2 falhas listadas acima.
