# Divergências da Fase 3

Diferenças entre o que foi implementado nas páginas do menu e os documentos de referência. Nada foi corrigido em silêncio: cada item tem a origem e quem decidiu. Itens "Implementação" são escolhas técnicas que aguardam o aceite do administrador. Bloco A revisado e aceito em 30/10/2026.

## Contatos e Clientes (bloco A)

| # | Documento | Implementado | Motivo | Decisão |
|---|---|---|---|---|
| 1 | Especificação 8.1: telefones, e-mails e endereços múltiplos (divergência 43 da Fase 2) | Tabelas `contato_telefones`, `contato_emails` e `contato_enderecos`, com um item principal em cada. O e-mail, o telefone e o WhatsApp únicos de `contatos` foram movidos para elas | Uma fonte só para cada dado | Aceita pelo administrador, 30/10/2026 |
| 2 | Especificação 8.1: dados complementares e documentação | Colunas novas em `contatos`. A flag de falecido é marcada sozinha quando há data de óbito | — | Aceita pelo administrador, 30/10/2026 |
| 3 | Especificação 8.8: busca contínua nas listas, sem Enter | A lista recarrega a página 300 ms depois da última tecla, a partir do 2º caractere, mantendo filtros e ordem | Regra "toda ação recarrega a página" | Aceita pelo administrador, 30/10/2026 |
| 4 | Especificação 8.7: CEP com busca de endereço | Consulta ao ViaCEP feita pelo navegador. Só o CEP sai do sistema. Se falhar, o endereço é digitado à mão | Serviço público e gratuito; não exige chave | Aceita pelo administrador, 30/10/2026 |
| 5 | Núcleo D-100: responsável pelo espólio cadastrado na ficha do falecido | Escolhe um contato existente ou digita o nome, e o sistema cria o contato só com o nome | Cadastro completo do responsável fica para a ficha dele | Aceita pelo administrador, 30/10/2026 |
| 6 | Especificação 8.1: abas Documentos e Notificações na ficha | Documentos mostra aviso até a ligação com o OneDrive (Fase 4). Notificações mostra os avisos do próprio usuário sobre o contato | Notificações são pessoais | Aceita pelo administrador, 30/10/2026 |
| 7 | Núcleo D-17a: alerta de conflito de interesse | Fica para a tela de Processos (B3), onde os vínculos são criados | — | Pendente para B3 |
| 8 | Núcleo D-92: aviso de contato sem CPF ou CNPJ "permanece até o preenchimento" | O aviso vai aos administradores; ao preencher o documento, ele é marcado como lido | — | Aceita pelo administrador, 30/10/2026 |
| 9 | Especificação 8.7: pessoa jurídica em maiúsculas | Pessoa física em Title Case com partículas em minúsculas. Pessoa jurídica (razão social e nome fantasia) fica exatamente como digitada | Decisão do administrador | D53, administrador, 30/10/2026 |
