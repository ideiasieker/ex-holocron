# Estado do Holocron em 04/11/2026 (fim do dia)

Registro do que foi decidido, feito e está pendente. Serve para retomar o trabalho sem perder o contexto.

## Ambientes

- Só existem dois ambientes previstos: `dev` (teste) e `prod` (produção), ambos no VPS.
- `dev` existe e está no ar (`holocron-dev`). `prod` (`holocron-prod`) **não foi criada**: depende de autorização explícita do administrador.
- Acesso ao VPS pelo alias SSH `holocron-claude` (usuário `claude`). O app de teste roda no contêiner `holocron-dev_app`, com código em `/var/www/html`. Contêineres encerrados com código 137 são restos de reimplantações antigas.
- Publicação: `develop` → pull request → `main`. Produção com deploy manual, depois de backup (`docs/infraestrutura-vps.md`, seção 6).

## Decisões de 04/11/2026

- **Dados reais no teste:** o teste roda sempre com os dados reais do escritório (decisão do administrador). Registrado em `CLAUDE.md` e na seção 6 de `docs/infraestrutura-vps.md`.
- **Migração para a produção:** acontece somente na primeira publicação. Leva conteúdo, configurações e contas conectadas. Tokens do Google e do OneDrive, senhas de e-mail e segredos de 2FA são criptografados com a `APP_KEY` e são recriptografados com a chave da produção (ou a mesma chave é usada), para as contas continuarem conectadas sem novo login. Nenhum segredo vai para o repositório ou para o chat.
- Depois da primeira cópia, teste e produção têm dados separados.

## Feito hoje (commits)

- Início: agenda com cores por tipo, dias separados, lightbox (`110aa40`).
- Início: movimentação processual com tabela, janela de 5 dias e olho para a publicação do DJEN (`6a89865`).
- Início: título da agenda à esquerda; "Próximos 7 dias" não aparece como filtro (`b7710f9`).
- Início: olho aparece mesmo quando a movimentação do DataJud é mais nova (`937e19b`).
- Coleta de publicações do DJEN por número CNJ dos processos monitorados (`b1a76c6`).
- Coleta por processo: publicação já existente não interrompe o job (`8cbd03c`, enviado em `81f896d`).
- Regra de dados e migração em `CLAUDE.md` e na infraestrutura (`81f896d` e `f9ed77d`).

## Estado atual da Início

- **Movimentação Processual:** tabela dos processos com andamento mais recente nos últimos 5 dias. Publicações do DJEN e movimentações do DataJud. O olho aparece só em linhas de publicação do DJEN, e só para quem tem a permissão `publicacoes.acessar`.
- **Agenda:** padrão de hoje até mais 7 dias. Período com Dia, Semana e Mês, com anterior, Hoje e próximo. Título do período à esquerda, sem o nome "Agenda". Legenda em uma linha, com 14px. Cores por tipo, dias separados por linha fina oliva, horário só para evento e audiência, lightbox em todos os itens.
- **Indicadores:** sem título. Uma linha por indicador, com barras empilhadas (Concluídas, Atrasadas, A concluir). Cancelados ficam fora. O seletor de usuário, equipe ou escritório existe só para administrador e advogado principal. Os demais veem os próprios dados.
- **Tarefas:** abrem em lightbox. Linha de responsável e etiquetas em 14px.
- **Fundos:** Indicadores em verde-oliva claro, Agenda em areia, Movimentação Processual em cinza claro. Menu lateral, topbar e botão de mensagens em branco. Tarefas em branco.

## Pendências

1. **Confirmar o deploy do teste** com a correção `81f896d`. No fim do dia, o contêiner ainda tinha o código antigo.
2. **Rodar a coleta por processo no teste.** A primeira rodada parou por publicação duplicada. Quando o código novo estiver no ar, rodar de novo. Vai entrar a publicação de 03/11/2026 do processo 0801582-16.2025.8.19.0068, e o olho deve aparecer na linha dele.
3. **Linha do tempo na ficha do processo:** reunir andamentos, prazos, tarefas e audiências do processo. Ainda não iniciada.
4. **Olho para movimentações do DataJud:** não existe vínculo com publicação. Qualquer casamento por processo e data precisa de confirmação antes de aplicar.
5. **Criar a produção:** só com autorização explícita. Decidir se a `APP_KEY` é a mesma do teste ou se os segredos são recriptografados na migração.
6. **Primeira publicação:** cópia do banco do teste para a produção, com backup antes do deploy.

## Testes

- Suíte completa: 754 testes passando (última rodada completa antes do ajuste da coleta; o ajuste passou no teste do job).
