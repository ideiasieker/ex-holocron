# Astrea: Financeiro > Faturas

Complementa `referencia/mapa-astrea-complemento.md`. Sem nomes de clientes, valores reais ou dados bancários.

## Estrutura da aba Faturas

Dois submenus, acessados pela aba Faturas:

1. **A faturar** (`collection-center/to-collect`)
2. **Emitidos** (`collection-center/collection`)

## 1. A faturar

- **Título:** "Mostrando N clientes com despesas, honorários e timesheets a faturar". Na visita havia 29 clientes.
- **Colunas:** Cliente, Despesas, Honorários, Timesheet e Total. Cada valor é a soma de lançamentos ainda não faturados.
- **Ações:** busca por texto e impressão. Clicar na linha abre o fechamento da fatura do cliente.

### Tela de fechamento (fatura de um cliente)

Cabeçalho:
- Nome do cliente e total a faturar.
- **Vencimento em:** data editável.
- **Conta para boleto:** seletor de conta bancária. Mostrou o aviso de que a emissão pelo PJBank foi descontinuada e de que a conta precisa migrar para o Asaas nas configurações.
- **Centro de custo:** seletor obrigatório, com status ativo ou inativo.

Corpo:
- Resumo: "Mostrando N despesa(s), N honorário(s) e N timesheet(s) a faturar".
- Três grupos (Despesas, Honorários e Timesheets). Cada grupo tem:
  - Checkbox de inclusão.
  - Seletor de categoria (Despesa do cliente, Honorários).
  - Lista de lançamentos, com checkbox por item, código, descrição, responsável, data e valor.
  - Timesheet mostra minutos.
- Total a faturar, atualizado conforme os checkboxes.
- Observações da fatura (campo de texto).
- **Emitido em:** data de emissão.

Ações:
- **Voltar:** sai sem fechar a fatura.
- **Fechar fatura e emitir boleto:** desabilitado quando a conta não está credenciada.
- **Fechar fatura:** fecha a fatura e a move para Emitidos. Ação de emissão: não executar sem aprovação.

## 2. Emitidos

- **Título:** "Mês de [mês] · N fatura(s) emitida(s)".
- **Colunas:** Número, Vencimento, Pagamento, Cliente e Valor.
- **Navegação:** setas para mês anterior e próximo, com botão "Este mês".
- **Busca:** campo "Encontre um faturamento".
- **Filtro avançado (ícone à esquerda da busca):**
  - Valor mínimo e máximo.
  - Vencimento em (período).
  - Pagamento em (período).
  - Mostrar: Todas, Recebidas ou Não recebidas.
  - Botões Cancelar e Aplicar.
- **Impressão:** ícone à direita.

Observado: outubro/2026 e setembro/2026 sem faturas emitidas.

## Regras observadas

- A fatura agrupa lançamentos de três origens: despesas do cliente, honorários e timesheets.
- Cada lançamento pode ser excluído da fatura pelo checkbox, sem apagar o lançamento.
- O centro de custo é obrigatório para fechar.
- A conta de boleto precisa estar credenciada. Hoje a configuração mostra migração do PJBank para o Asaas.
- Emitir boleto é uma ação de cobrança real. No mapa, tratar como ação com confirmação.

## Observações para o Holocron

- **Modelo:** fatura é agregado de lançamentos já existentes, não um lançamento novo. Relação de muitos para um, com inclusão e exclusão por item.
- **Estados:** a fatura tem estados "a faturar", "emitida" e "paga". Pode ter datas de vencimento e pagamento separadas.
- **Cobrança:** a emissão de boleto depende de provedor externo e de conta credenciada. Modelar como integração, não como dado próprio.
- **Centro de custo:** obrigatório no fechamento. Decidir se é obrigatório também no lançamento.
- **Filtros:** valor, vencimento, pagamento e situação de recebimento. Suficientes para a 0.1.
- **Faturamento de timesheet:** minutos viram valor na fatura. Definir a regra de conversão de tempo em valor.

## Pendências

- Não emiti nenhuma fatura nem cliquei em ações de fechamento.
- Não abri o boleto de nenhuma fatura emitida, porque não há fatura emitida na visita.
- Não testei o filtro avançado com dados reais, porque o mês não tinha faturas.
