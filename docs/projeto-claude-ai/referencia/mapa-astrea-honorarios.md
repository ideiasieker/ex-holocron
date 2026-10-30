# Astrea: honorários em processos e casos

Complementa `referencia/mapa-astrea-faturas.md`. Sem valores reais, nomes, histórico clínico ou dados de partes.

## Onde o lançamento de honorários fica

- O lançamento financeiro de honorários fica **dentro da ficha do processo ou do caso**, no bloco "Honorários". Não existe lançamento de honorário solto na tela de Financeiro.
- A aba Financeiro > Faturas agrega esses lançamentos por cliente (ver `mapa-astrea-faturas.md`).

## Blocos financeiros na ficha

Cada ficha (processo e caso) tem três blocos na coluna direita:

- **Honorários:** Faturado, A faturar e Total lançado.
- **Despesas:** Reembolsado, A reembolsar e Total lançado.
- **Timesheet:** Faturado, A faturar e Total lançado, com minutos.

### Ícones do bloco Honorários (aparecem ao passar o mouse sobre o título)

1. **Recolher (seta):** esconde o conteúdo do bloco. Clicar de novo reabre. Não altera dados.
2. **Adicionar (+):** abre um menu com duas opções:
   - **Honorário:** formulário "Adicionar honorários". Campos: vencimento, valor ou valor com desconto, descrição, opção de repetir mensalmente, botão "Adicionar" com número de linhas, e uma linha por lançamento com processo/caso/atendimento, cliente e responsável. Cancelar e Salvar. Cancelado sem salvar.
   - **Honorário com % no êxito:** variante para honorário de êxito. Não abri.
3. **Abrir em tela cheia:** leva à página **Faturamento** (`billing/honorary`).

### Página Faturamento (tela cheia)

- **Abas:** Honorários, Timesheets e Despesas.
- **Totais (topo):** total lançado (bruto), total faturado/recebido (líquido) e total a faturar (líquido).
- **Filtro:** campo de busca por qualquer termo, com chips de filtro (ex.: "Caso: ..."). Botões de impressão, exportação e atualização. Botão "Adicionar" com menu.
- **Colunas (Honorários):** Status (a faturar ou recebido, com ícone), Vencimento, Descrição, Caso/Cliente (com pasta), Responsável, Valor bruto e Valor recebido.
- **Descrição de êxito:** aparece como "Êxito N/M", indicando parcela de honorário de êxito. Um lançamento de êxito gera parcelas.
- **Timesheets:** mesmas colunas, com tempo no lugar do valor. Sem registros no caso visitado.
- **Despesas:** colunas Status, Data, Descrição, Processo/Cliente e Valor. Sem registros no caso visitado.

## Diferença entre processo e caso

- **Processo (N267, alimentos):** blocos financeiros zerados.
- **Caso (mesma pasta N267):** lançamentos de honorários, com parcelas de êxito.
- Conclusão: o financeiro fica em cada ficha separadamente. Decidir no Holocron se honorário pertence ao caso, ao processo ou à pasta.

## Estrutura do caso

- **Cabeçalho:** título, tipo (Caso), pasta, cliente, status, responsável e criado por.
- **Abas:** Resumo, Atividades e Histórico.
- **Resumo:** Dados do caso, Últimos históricos (registros livres com data e autor), Próximas atividades, Documentos, Atendimentos, Honorários, Despesas e Timesheet, Apensos.
- **Diferença do processo:** o caso não tem número CNJ, recursos e desdobramentos, nem valores de causa.

## Sensibilidade (Holocron)

- O campo "Últimos históricos" do caso pode conter **dados de saúde e de filiação de menores e de partes**. Não copiar nem resumir.
- Requisito: observações de caso com dados de saúde exigem acesso restrito e registro de quem acessou.

## Pendências

- Não abri a opção "Honorário com % no êxito" nem salvei qualquer lançamento.
- Não vi o detalhe de uma parcela individual nem a regra de cálculo de êxito.
- Não testei o botão "Adicionar" da página Faturamento.
