# Estado da exploração do Astrea e pendências

Exploração somente leitura. Nenhum dado de cliente, processo, equipe ou pessoa foi copiado. Nada foi salvo, enviado, excluído ou submetido.

## Telas visitadas (resumo)

- **Acesso (Administração):** Usuários (perfis de acesso: Colaborador, Advogado supervisionado, Advogado com autonomia, Coordenador) e Clientes (0 na conta de exploração). Formulário Adicionar acesso para cliente: Tipo de acesso (Padrão ou Simplificado), Nome, E-mail, filtros de histórico e acesso aos processos. Cancelado sem enviar convite.
- **Kanban:** Quadro Padrão (A Fazer, Fazendo, Concluída) e Quadro Tarefas (A Fazer, Concluído). Formulário Adicionar tarefa (Descrição e Responsável obrigatórios). Editar coluna: nome até 25 caracteres e seis cores. Cancelados.
- **Financeiro:** Lançamentos por mês, filtro de busca sensível à grafia. Faturas > A faturar (0 clientes listados na conta). Faturamento com menu Adicionar (Timesheet, Honorário, Honorário com % no êxito, Despesa). Cancelados sem salvar.
- **Processos e casos:** ficha de processo com blocos Honorários, Despesas e Timesheet na coluna direita. Ficha de caso com Honorários.
- **Contatos:** fichas PJ (tipo Contato) com abas Cadastro, Documentos, Atendimentos, Processos e Notificações. Sem abas financeiras.
- **Publicações:** contadores por dia, busca, filtros de Estados e Status (Tratada, Não tratada, Descartada). Publicação não tratada: menu Tratamentos com Adicionar prazo, audiência, tarefa, evento e histórico manual. Publicação tratada: mesmo menu, mais Voltar publicação para não tratada.
- **Administração:** Escritório (regra de faturamento: percentual do escritório de 30% sobre o valor bruto, mínimo de R$ 0,01), Equipe (três equipes), Publicações (configurações), Integrações (WhatsApp), Certificado Digital (sem certificado), Segurança (2FA opcional), Modelos de documento (dois modelos).

## Regra de PJ no Astrea

- Em pessoa jurídica, quem efetua o pagamento é o sócio (pessoa física). O lançamento fica no nome do sócio em "Recebido de".
- A PJ aparece no vínculo do processo ou caso e na descrição do lançamento.
- O financeiro da PJ fica na ficha do processo ou caso vinculado, e não na ficha de contato.

## Saldo a faturar (conferido)

- Caso com honorários: Faturado R$ 1.500,00, A faturar R$ 500,00, Total R$ 2.000,00.
- Processo de PJ: Faturado R$ 10.000,00, A faturar R$ 14.000,00, Total R$ 24.000,00.
- A aba Faturas > A faturar não consolida o saldo por cliente PF ou PJ. Esse é o requisito que o Holocron precisa atender.

## Publicações (conta de exploração)

- Contadores do dia e total de não tratadas. Busca por processo, sugestões por recurso e processo.
- Linhas sem vínculo: "Processo não encontrado" e "Iniciar busca de processo". A busca no tribunal fica em "Buscando processo no tribunal..." por mais de 20 segundos sem resultado.
- Formulários de tratamento (cancelados, nada gravado): prazo (Título, Prazo em dias úteis ou corridos, Data limite, Alerta, Responsável, Quadro e Coluna), audiência, tarefa, evento e histórico manual.
- Não foram usados Descartar nem Concluir, por pedido expresso.

## Pendências

1. Publicações: testar Estados e Descartada até o fim, e o vínculo manual pelo botão "+" da linha, sem salvar.
2. Financeiro: feito (honorário com % no êxito e Faturamento).
3. Ficha PJ: feito (financeiro fica no processo ou caso).
4. Administração: feito.
5. Opcionais: feito (todos abertos e cancelados).
6. Fora do escopo: Criação de peças, Migração, Suporte e links externos.

Em aberto, fora do Astrea: domínio de produção e nome do repositório/branch do Holocron.

## Observações para o Holocron

- Perfis de acesso: Coordenador edita e exclui tudo; Advogado supervisionado age só sobre o que criou ou sobre o que é responsável.
- Cliente financeiro: para PJ, o pagador é o sócio (pessoa física) e a PJ fica no vínculo do processo ou caso.
- Saldo a receber: mostrar quanto falta receber por cliente (PF ou PJ), independente de o honorário estar atrelado a processo ou cliente.
- Despesas e Timesheet ficam no processo e compõem o saldo do cliente.

## Pendências - Agente de Sugestão de Prazos Processuais (06/11/2026)

**Status**: Implementado em develop, aguardando testes no dev

**Commits publicados:**
- `24fbe1e` - Implementação completa (DTO, serviço, controller, componente Blade, testes 5/5 ✅)
- `82ec272` - Correção + integração em seção Tratar

**Pendências atuais:**
1. ⚠️ **Cache do servidor dev** - Erro `Call to undefined method App\Models\Publicacao::prazos()` persiste
   - Executar no dev: `php artisan view:clear && php artisan config:clear && php artisan cache:clear && php artisan clear-compiled && composer dumpautoload`
   - Se persistir: capturar stack trace completo do erro
   
2. ✅ **Código principal** - Tudo corrigido localmente:
   - `app/Services/SugestorPrazo.php` - correção `prazos()` → `prazo()` (linha 78)
   - `app/Http/Controllers/PrazoSugestaoController.php` - novo controller para APIs
   - `resources/views/components/sugestao-prazo.blade.php` - componente lateral
   - `resources/views/components/sugestao-prazo-tratar.blade.php` - novo componente integrado em Tratar

3. 🧪 **Testes** - Pronto para rodar:
   - Teste unitário: `php artisan test tests/Unit/SugestorPrazoTest.php` (5/5 passando localmente)
   - Teste de feature: `php artisan test tests/Feature/PublicacaoSugestaoTest.php` (pronto)

4. 🔍 **Verificação funcional no dev**:
   - Abrir publicação → verificar sugestão lateral
   - Verificar sugestão na seção "Tratar"
   - Clicar "Usar sugestão" → verificar pré-preenchimento
   - Clicar "Confirmar e criar prazo" → verificar criação

**Arquitetura**:
- Extração cascata: JSON (confiança 1.0) > Regex (0.8) > Manual (0.5)
- Margem de segurança: -2 dias úteis sempre
- Cache Redis de feriados: TTL 7 dias
- Sugestão em 2 lugares: card lateral + integrada em Tratar
- Regra de faturamento do escritório: percentual sobre o valor bruto, com valor mínimo. Confirmar percentual e mínimo antes de modelar.
- Publicações: tratar gera prazo, audiência, tarefa, evento ou histórico manual; descartar tira da lista; concluir encerra a publicação; publicação tratada pode voltar para não tratada.
- Busca financeira sensível à grafia: considerar busca tolerante.
