# Tarefas — Fase 3 (páginas do menu)

Objetivo: entregar, de forma simples e funcional, as páginas de todos os itens do menu (especificação funcional, seções 1 e 5). Ajustes finos de estética ficam para o fim (pedido do administrador, 30/10/2026).

A especificação manda seguir "a ordem de prioridade da Fase 1", que não foi escrita. A ordem abaixo segue as dependências: tudo começa no contato (D39), depois vêm o jurídico, a rotina, o financeiro, as configurações, os relatórios e, por último, o que depende das integrações da Fase 4. O administrador pode reordenar.

Regras de todas as telas:
- Toda ação recarrega a página. Alpine só para interações locais (abas, máscaras, mostrar e esconder).
- Listas com busca que ignora acentos, a partir do 2º caractere, cerca de 300 ms depois da última tecla, sem Enter (especificação 8.8). A busca recarrega a página, mantendo filtros e ordenação.
- Máscaras e normalização de dados conforme a especificação 8.7.
- Excluir pede motivo. Permissões pela matriz (D35) e pelo nível de acesso do registro.
- Cada tarefa tem testes de feature. Divergências vão para `docs/divergencias-fase-3.md`.

## Bloco A — Contatos e Clientes
- **A1. Dados do contato**: telefones, e-mails e endereços múltiplos; informações complementares; documentação (especificação 8.1, Clientes). Nome normalizado (PF em Title Case, PJ em maiúsculas). CPF e CNPJ validados pelo dígito.
- **A2. Lista de contatos e de clientes**: busca, filtros por tipo e perfil. Clientes é a mesma lista, só com perfil Cliente (D37).
- **A3. Ficha, cadastro e edição**: abas Informações Pessoais, Complementares e Documentação, com busca de endereço por CEP; abas de Atendimentos, Casos, Processos, Documentos e Notificações na ficha. Exclusão com motivo. Aviso aos administradores para contato sem CPF ou CNPJ (D-92). Óbito com responsável pelo espólio (D-98 a D-101).

## Bloco B — Jurídico
- **B1. Atendimento**: lista, registro, participantes, proposta versionada, documentos solicitados, registros adicionais, aceite que abre o caso (D-77 a D-89).
- **B2. Casos**: lista com filtro Convertidos, ficha, histórico, conversão em processo (D39, D40, D-68 a D-76).
- **B3. Processos**: lista, ficha com partes, equipe, nível de acesso, andamentos, marcação de importante, alerta de conflito de interesse (D-55 a D-67, D-17a).
- **B4. Publicações**: indicadores, filtros, tratar e descartar (D-102 a D-111, D42).

## Bloco C — Rotina
- **C1. Tarefas**: lista e kanban, comentários, feito, conclusão e cancelamento (D-42 a D-54, D44).
- **C2. Prazos e Audiências**: prazos com histórico e remarcação, audiências com resultado (D08, D-84 a D-87a).
- **C3. Agenda**: eventos e audiências em lista, dia, semana e mês (D-11, D-23a, D-33).
- **C4. Timesheet**: lançamentos de horas e o cronômetro da topbar.
- **C5. Área de Trabalho**: página inicial com prazos próximos, tarefas a cumprir, atrasos e notificações.

## Bloco D — Financeiro
- **D1. Lançamentos** com rateio congelado e aprovação (D-112 a D-119, D51, D52).
- **D2. Honorários** e regras de rateio.
- **D3. Livro Caixa** e painel de bloqueios de honorários (D20 a D25, D46).

## Bloco E — Configurações
- **E1. Usuários**: cadastro completo (substitui a tela provisória).
- **E2. Permissões**: edição da matriz (D35).
- **E3. Sistema**: listas (já existe), equipes, feriados.
- **E4. Fluxos de tarefas**.
- **E5. Integrações, WhatsApp Business e Aparência**: telas de configuração; a conexão real fica para a Fase 4.

## Bloco F — Relatórios
- **F1.** Os 10 relatórios, com exportação CSV. Relatórios com valores só para Administrador e Advogado Principal (D45).

## Bloco G — Documentos e Mensagens
- **G1. Documentos**: os 7 itens. Arquivos dependem do OneDrive (Fase 4); nesta fase entram as telas e os cadastros.
- **G2. Mensagens**: Internas completas; Webmail depende da Fase 4.
