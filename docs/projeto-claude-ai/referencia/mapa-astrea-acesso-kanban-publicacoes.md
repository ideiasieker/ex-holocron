# Mapa Astrea: Acesso, Kanban e Publicações

Documento de referência para o Holocron. Exploração somente leitura. Nenhum dado de cliente, processo, equipe ou pessoa foi copiado.

## Administração > Acesso

Abas de Administração: Escritório, Equipe, Acesso, Publicações, Modelos de documento, Integrações, Certificado Digital, Segurança.

Subabas de Acesso: Usuários e Clientes.

### Usuários
- Lista com colunas: nome/email, perfil de acesso, admin, honorários, financeiro, status e menu (Editar, Desativar).
- Filtro "Mostrar apenas usuários ativos" e campo de busca.
- Formulário Editar usuário (rota admin/access/add-edit-user/{id}):
  - Nome e Email (email bloqueado para edição).
  - Perfil de acesso: Colaborador, Advogado supervisionado, Advogado com autonomia, Coordenador.
  - Administrador do sistema (configura o Astrea, cria usuários, edita perfis de acesso).
  - Acesso ao módulo financeiro (lançamentos, faturas, fluxo de caixa, configurações da conta e centros de custo).
  - Acesso aos honorários fora do módulo financeiro (adicionar, editar e visualizar honorários nos contatos e na aba de faturamento).
  - Botões Cancelar e Salvar.

### Perfis de acesso (regras)
- Colaborador: regras não detalhadas na exploração.
- Advogado supervisionado: pode concluir tarefas e eventos em que é responsável ou envolvido; adicionar e editar tarefas e eventos que criou; adicionar, editar e concluir prazos e audiências que criou. Não pode editar nem excluir informações, tarefas ou eventos de outros usuários; não pode concluir, editar ou excluir prazos e audiências delegados a ele.
- Coordenador: pode editar e excluir qualquer tarefa, evento, prazo e audiência, e informações de outros usuários.

### Clientes
- Lista de acesso simplificado de clientes, com nome/email, tipo de acesso, link de acesso simplificado e status.
- Filtro "Mostrar apenas clientes ativos".
- Ação "Adicionar acesso para cliente" (não aberta).

## Gestão Kanban

- Seletor de quadro com dois quadros: Padrão e Tarefas.
- Filtros: período (Este mês, mês/ano), Minhas atribuições, Todos os tipos, etiquetas e busca.
- Quadro Padrão: colunas A Fazer, Fazendo e Concluída. Cards com etiquetas (por área e responsável), título, tipo, data e iniciais do responsável.
- Quadro Tarefas: colunas A Fazer e Concluído.
- Botão "Nova atividade" em cada coluna e botão azul "+" no topo.
- Menu da coluna: criar Tarefa, Evento, Prazo ou Audiência; Editar coluna; Excluir coluna (desabilitado quando a coluna tem itens).

## Publicações

- Cartões de contagem: não tratadas de hoje, tratadas hoje, descartadas hoje e não tratadas.
- Busca por processo ou termo, com filtros Estados (lista de UFs) e Status (Tratada, Não tratada, Descartada).
- Filtro avançado: data de divulgação (intervalo), responsável do processo, tipo da publicação (Diários oficiais, Intimações eletrônicas, Todos), vínculo com processo (Sim, Não, Todos) e status das intimações eletrônicas (Aberta, Não aberta, Todas).
- Chips de filtro ativos abaixo da busca, com botão para remover cada um.
- Ícones: impressão, exportação e atualização.
- Banner de IA para tratamentos sugeridos.
- Filtro padrão aberto: status "Não tratada" e data de divulgação do dia.

Status: não foram visitados os links de publicações com conteúdo, pois a conta de exploração não tinha publicações. Pendente: explorar com outra conta que tenha publicações.
