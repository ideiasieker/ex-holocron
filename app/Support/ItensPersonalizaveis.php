<?php

namespace App\Support;

use App\Models\EscritorioDados;

/**
 * Itens de tela que podem ter cor própria, um a um (Configurações › Aparência).
 * A cor salva vale para o tema Dashboard, que o escritório oferece a todos os usuários.
 *
 * Regra: todo item listado aqui precisa existir na tela como data-personalizavel="chave",
 * e toda tela que tiver data-personalizavel precisa ter o item listado aqui.
 * Teste: ItensPersonalizaveisTest. Ao criar um campo, bloco ou botão novo, cadastre-o aqui.
 */
class ItensPersonalizaveis
{
    /**
     * @var array<string, array{pagina: string, rotulo: string, padrao: string}>
     */
    public const ITENS = [
        'inicio.tarefas' => ['pagina' => 'Início', 'rotulo' => 'Bloco Tarefas (fundo)', 'padrao' => '#FFFFFF'],
        'inicio.movimentacao' => ['pagina' => 'Início', 'rotulo' => 'Bloco Movimentação processual (fundo)', 'padrao' => '#FFFFFF'],
        'inicio.indicadores' => ['pagina' => 'Início', 'rotulo' => 'Bloco Indicadores (fundo)', 'padrao' => '#FFFFFF'],
        'inicio.agenda' => ['pagina' => 'Início', 'rotulo' => 'Bloco Agenda (fundo)', 'padrao' => '#FFFFFF'],
        'inicio.agenda.botao_modo' => ['pagina' => 'Início', 'rotulo' => 'Botões Dia, Semana e Mês da Agenda', 'padrao' => '#EFEEE3'],
        'inicio.indicadores.botao_modo' => ['pagina' => 'Início', 'rotulo' => 'Botões de período dos Indicadores', 'padrao' => '#EFEEE3'],
        'inicio.botao_aplicar' => ['pagina' => 'Início', 'rotulo' => 'Botão Aplicar do filtro (Tarefas)', 'padrao' => '#E5E7EB'],
        'processos.tabela' => ['pagina' => 'Processos', 'rotulo' => 'Tabela de processos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.botao_novo' => ['pagina' => 'Processos', 'rotulo' => 'Botão Novo processo (fundo)', 'padrao' => '#A8A254'],
        'tarefas.tabela' => ['pagina' => 'Tarefas', 'rotulo' => 'Tabela de tarefas (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.botao_nova' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Nova tarefa (fundo)', 'padrao' => '#A8A254'],
        'contatos.tabela' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.botao_novo' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Novo contato (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.tabela' => ['pagina' => 'Atendimentos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.botao_novo' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Novo atendimento (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.tabela' => ['pagina' => 'Publicações', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'notificacoes.tabela' => ['pagina' => 'Notificações', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.botao_novo' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Novo prazo (fundo)', 'padrao' => '#A8A254'],
        'audiencias.botao_novo' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Nova audiência (fundo)', 'padrao' => '#A8A254'],
        'agenda.tabela' => ['pagina' => 'Agenda', 'rotulo' => 'Lista de compromissos (fundo)', 'padrao' => '#FFFFFF'],
        'agenda.botao_novo' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Novo evento (fundo)', 'padrao' => '#A8A254'],
        'usuarios.tabela' => ['pagina' => 'Usuários', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'usuarios.botao_novo' => ['pagina' => 'Usuários', 'rotulo' => 'Botão Novo usuário (fundo)', 'padrao' => '#A8A254'],
        'contratos.tabela' => ['pagina' => 'Contratos', 'rotulo' => 'Tabela (fundo)', 'padrao' => '#FFFFFF'],
        'contratos.botao_novo' => ['pagina' => 'Contratos', 'rotulo' => 'Botão Novo contrato (fundo)', 'padrao' => '#A8A254'],
        'mensagens.botao_novo' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Nova mensagem (fundo)', 'padrao' => '#A8A254'],
        'financeiro.botao_novo' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Novo lançamento (fundo)', 'padrao' => '#A8A254'],
        'processos.bloco_dados' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Dados do processo (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_partes' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Partes (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_historicos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Últimos históricos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_recursos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Recursos e desdobramentos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_apensos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Apensos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_proximas' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Próximas atividades (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_atendimentos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Atendimentos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_honorarios' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Honorários (fundo)', 'padrao' => '#FFFFFF'],
        'processos.bloco_despesas' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Despesas (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.financeiro.bloco_datas_pagamento' => ['pagina' => 'Configurações', 'rotulo' => 'Datas de pagamento (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.ficha.bloco_historico' => ['pagina' => 'Tarefas', 'rotulo' => 'Histórico (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.ficha.bloco_comentarios' => ['pagina' => 'Tarefas', 'rotulo' => 'Comentários (fundo)', 'padrao' => '#FFFFFF'],
        'agenda.evento_form.bloco_vinculo' => ['pagina' => 'Agenda', 'rotulo' => 'Vínculo (fundo)', 'padrao' => '#FFFFFF'],
        'agenda.evento_form.bloco_responsaveis' => ['pagina' => 'Agenda', 'rotulo' => 'Responsáveis (fundo)', 'padrao' => '#FFFFFF'],
        'agenda.evento_form.botao_cancelar' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'agenda.evento.botao_adicionar_ao_google_agenda' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Adicionar ao Google Agenda (fundo)', 'padrao' => '#A8A254'],
        'agenda.evento.botao_entrar_no_meet' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Entrar no Meet (fundo)', 'padrao' => '#A8A254'],
        'agenda.evento.botao_marcar_como_realizado' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Marcar como realizado (fundo)', 'padrao' => '#A8A254'],
        'agenda.evento.botao_voltar_a_agendado' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Voltar a agendado (fundo)', 'padrao' => '#A8A254'],
        'agenda.evento.botao_editar' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Editar (fundo)', 'padrao' => '#A8A254'],
        'arquivos.index.botao_abrir_a_pasta_do_cliente' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Abrir a pasta do cliente (fundo)', 'padrao' => '#A8A254'],
        'arquivos.index.botao_abrir_a_pasta_do_processo' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Abrir a pasta do processo (fundo)', 'padrao' => '#A8A254'],
        'arquivos.index.botao_criar_a_pasta' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Criar a pasta (fundo)', 'padrao' => '#A8A254'],
        'arquivos.index.botao_compartilhar_esta_pasta' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Compartilhar esta pasta (fundo)', 'padrao' => '#A8A254'],
        'arquivos.abrir.botao_editar_online' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Editar online (fundo)', 'padrao' => '#A8A254'],
        'arquivos.abrir.botao_editar_no_computador' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Editar no computador (fundo)', 'padrao' => '#A8A254'],
        'arquivos.abrir.botao_baixar' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Baixar (fundo)', 'padrao' => '#A8A254'],
        'arquivos.abrir.botao_versoes' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Versões (fundo)', 'padrao' => '#A8A254'],
        'arquivos.abrir.botao_voltar_a_pasta' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Voltar à pasta (fundo)', 'padrao' => '#A8A254'],
        'arquivos.compartilhar.botao_voltar_a_pasta' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Voltar à pasta (fundo)', 'padrao' => '#A8A254'],
        'arquivos.versoes.botao_voltar_a_pasta' => ['pagina' => 'Arquivos', 'rotulo' => 'Botão Voltar à pasta (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.form.bloco_quando_e_como' => ['pagina' => 'Atendimentos', 'rotulo' => 'Quando e como (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.form.bloco_para_o_contrato_e_a_procuracao' => ['pagina' => 'Atendimentos', 'rotulo' => 'Para o contrato e a procuração (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.form.botao_cancelar' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_entrar_no_meet' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Entrar no Meet (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_agendar' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Agendar (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_editar' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Editar (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.bloco_criar_uma_tarefa_para_este_atendimento' => ['pagina' => 'Atendimentos', 'rotulo' => 'Criar uma tarefa para este atendimento? (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.bloco_contatos' => ['pagina' => 'Atendimentos', 'rotulo' => 'Contatos (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.bloco_quando_e_como' => ['pagina' => 'Atendimentos', 'rotulo' => 'Quando e como (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.bloco_o_que_foi_conversado' => ['pagina' => 'Atendimentos', 'rotulo' => 'O que foi conversado (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.bloco_resultado' => ['pagina' => 'Atendimentos', 'rotulo' => 'Resultado (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.bloco_para_o_contrato_e_a_procuracao' => ['pagina' => 'Atendimentos', 'rotulo' => 'Para o contrato e a procuração (fundo)', 'padrao' => '#FFFFFF'],
        'atendimentos.ficha.botao_abrir_mensagem' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Abrir mensagem (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_confirmar_aceite' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Confirmar aceite (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_versao_1_registrar_proposta' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão versao + 1) : \'Registrar proposta\' }} (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_incluir' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Incluir (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.botao_registrar' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Registrar (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.ficha.bloco_nova_tarefa' => ['pagina' => 'Atendimentos', 'rotulo' => 'Nova tarefa (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.bloco_telefone' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Telefone (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.botao_adicionar_telefone' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Adicionar telefone (fundo)', 'padrao' => '#A8A254'],
        'contatos.form.bloco_e_mail' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'E-mail (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.botao_adicionar_e_mail' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Adicionar e-mail (fundo)', 'padrao' => '#A8A254'],
        'contatos.form.bloco_site_e_redes_sociais' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Site e redes sociais (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.botao_adicionar_site_ou_rede' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Adicionar site ou rede (fundo)', 'padrao' => '#A8A254'],
        'contatos.form.bloco_endereco' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Endereço (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.botao_adicionar_endereco' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Adicionar endereço (fundo)', 'padrao' => '#A8A254'],
        'contatos.form.bloco_outros_dados' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Outros dados (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.bloco_contas_bancarias' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Contas bancárias (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.form.botao_adicionar_herdeiro' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Adicionar herdeiro (fundo)', 'padrao' => '#A8A254'],
        'contatos.form.botao_cancelar' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'contatos.ficha.botao_editar' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Editar (fundo)', 'padrao' => '#A8A254'],
        'contatos.ficha.bloco_informacoes_pessoais' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Informações pessoais (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.ficha.bloco_telefones_e_mails_e_enderecos' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Telefones, e-mails e endereços (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.ficha.bloco_informacoes_complementares' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Informações complementares (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.ficha.bloco_documentacao' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Documentação (fundo)', 'padrao' => '#FFFFFF'],
        'contatos.ficha.botao_novo_atendimento' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Novo atendimento (fundo)', 'padrao' => '#A8A254'],
        'contatos.ficha.botao_novo_processo' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Novo processo (fundo)', 'padrao' => '#A8A254'],
        'contatos.ficha.botao_abrir_a_pasta_do_cliente' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Abrir a pasta do cliente (fundo)', 'padrao' => '#A8A254'],
        'financeiro.estagiarios.botao_ver' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Ver (fundo)', 'padrao' => '#A8A254'],
        'financeiro.estagiarios.bloco_total_por_estagiario' => ['pagina' => 'Financeiro', 'rotulo' => 'Total por estagiário (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.honorarios.bloco_total_devido_por_usuario' => ['pagina' => 'Financeiro', 'rotulo' => 'Total devido por usuário (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.honorarios.bloco_prontos_para_pagar_recebidos' => ['pagina' => 'Financeiro', 'rotulo' => 'Prontos para pagar (recebidos) (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.honorarios.bloco_meus_honorarios' => ['pagina' => 'Financeiro', 'rotulo' => 'Meus honorários (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.lancamento_form.botao_lancar' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Lançar (fundo)', 'padrao' => '#A8A254'],
        'financeiro.lancamento.botao_informar_pagamento' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Informar pagamento (fundo)', 'padrao' => '#A8A254'],
        'financeiro.lancamento.botao_situacao_app_enums_situacaolancamento_pagamentoinformado_aprovar_e_dar_baixa_dar_baixa' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão situacao === \App\Enums\SituacaoLancamento::PagamentoInformado ? \'Aprovar e dar baixa\' : \'Dar baixa\' }} (fundo)', 'padrao' => '#A8A254'],
        'financeiro.lancamento.bloco_rateio' => ['pagina' => 'Financeiro', 'rotulo' => 'Rateio (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.lancamento.botao_aplicar_regra' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Aplicar regra (fundo)', 'padrao' => '#A8A254'],
        'financeiro.livro_caixa.botao_buscar' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'financeiro.livro_caixa.botao_imprimir' => ['pagina' => 'Financeiro', 'rotulo' => 'Botão Imprimir (fundo)', 'padrao' => '#A8A254'],
        'financeiro.livro_caixa.bloco_honorarios_bloqueados_por_atraso' => ['pagina' => 'Financeiro', 'rotulo' => 'Honorários bloqueados por atraso (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.transferencias.bloco_solicitar_transferencia' => ['pagina' => 'Financeiro', 'rotulo' => 'Solicitar transferência (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.transferencias.bloco_aguardando_aprovacao' => ['pagina' => 'Financeiro', 'rotulo' => 'Aguardando aprovação (fundo)', 'padrao' => '#FFFFFF'],
        'financeiro.transferencias.bloco_decididas' => ['pagina' => 'Financeiro', 'rotulo' => 'Decididas (fundo)', 'padrao' => '#FFFFFF'],
        'mensagens.email_lista.botao_mensagem_interna' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão + Mensagem interna (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email_lista.botao_novo_e_mail' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão + Novo e-mail (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email_lista.botao_filtrar' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Filtrar (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email.bloco_processo' => ['pagina' => 'Mensagens', 'rotulo' => 'Processo (fundo)', 'padrao' => '#FFFFFF'],
        'mensagens.email.botao_confirmar_esta_sugestao' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Confirmar esta sugestão (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email.botao_vincular' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Vincular (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email.bloco_responder' => ['pagina' => 'Mensagens', 'rotulo' => 'Responder (fundo)', 'padrao' => '#FFFFFF'],
        'mensagens.email.botao_enviar_resposta' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Enviar resposta (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email.bloco_restaurar' => ['pagina' => 'Mensagens', 'rotulo' => 'Restaurar (fundo)', 'padrao' => '#FFFFFF'],
        'mensagens.email.botao_restaurar_da_lixeira' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Restaurar da Lixeira (fundo)', 'padrao' => '#A8A254'],
        'mensagens.email.bloco_excluir' => ['pagina' => 'Mensagens', 'rotulo' => 'Excluir (fundo)', 'padrao' => '#FFFFFF'],
        'mensagens.email.botao_mover_para_a_lixeira' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Mover para a Lixeira (fundo)', 'padrao' => '#A8A254'],
        'mensagens.form.botao_enviar' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Enviar (fundo)', 'padrao' => '#A8A254'],
        'mensagens.show.botao_responder' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Responder (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_anterior' => ['pagina' => 'Notificações', 'rotulo' => 'Botão ‹ Anterior (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_proxima' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Próxima › (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_voltar_a_lista' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Voltar à lista (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_abrir_o_item_relacionado' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Abrir o item relacionado (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_marcar_como_lida' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Marcar como lida (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_voltar_a_caixa' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Voltar à caixa (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.mostrar.botao_arquivar' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Arquivar (fundo)', 'padrao' => '#A8A254'],
        'perfil.dados.bloco_foto' => ['pagina' => 'Perfil', 'rotulo' => 'Foto (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.dados.botao_enviar_foto' => ['pagina' => 'Perfil', 'rotulo' => 'Botão Enviar foto (fundo)', 'padrao' => '#A8A254'],
        'perfil.dados.botao_salvar_dados' => ['pagina' => 'Perfil', 'rotulo' => 'Botão Salvar dados (fundo)', 'padrao' => '#A8A254'],
        'perfil.dados.bloco_ficha_de_cadastro' => ['pagina' => 'Perfil', 'rotulo' => 'Ficha de cadastro (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.dados.botao_abrir_minha_ficha' => ['pagina' => 'Perfil', 'rotulo' => 'Botão Abrir minha ficha (fundo)', 'padrao' => '#A8A254'],
        'perfil.dados.bloco_senha_e_2fa' => ['pagina' => 'Perfil', 'rotulo' => 'Senha e 2FA (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.emails.bloco_acesso' => ['pagina' => 'Perfil', 'rotulo' => 'Acesso (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.emails.bloco_e_mails_pessoais' => ['pagina' => 'Perfil', 'rotulo' => 'E-mails pessoais (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.emails.bloco_novo_e_mail_pessoal' => ['pagina' => 'Perfil', 'rotulo' => 'Novo e-mail pessoal (fundo)', 'padrao' => '#FFFFFF'],
        'perfil.emails.botao_cadastrar' => ['pagina' => 'Perfil', 'rotulo' => 'Botão Cadastrar (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia_form.bloco_processo' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Processo (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.audiencia_form.bloco_responsaveis' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Responsáveis (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.audiencia_form.botao_cancelar' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.botao_adicionar_ao_google_agenda' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Adicionar ao Google Agenda (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.botao_entrar_na_sala' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Entrar na sala (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.botao_criar_as_tarefas_marcadas' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Criar as tarefas marcadas (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.bloco_resultado' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Resultado (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.audiencia.botao_registrar' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Registrar (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.botao_salvar' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Salvar (fundo)', 'padrao' => '#A8A254'],
        'prazos.audiencia.bloco_pedidos_de_remarcacao_pendentes' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Pedidos de remarcação pendentes (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.prazo_form.botao_cancelar' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'prazos.prazo.botao_adicionar_ao_google_agenda' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Adicionar ao Google Agenda (fundo)', 'padrao' => '#A8A254'],
        'prazos.prazo.bloco_pedidos_de_remarcacao_pendentes' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Pedidos de remarcação pendentes (fundo)', 'padrao' => '#FFFFFF'],
        'prazos.prazo.bloco_historico_de_versoes' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Histórico de versões (fundo)', 'padrao' => '#FFFFFF'],
        'processos.consulta.botao_consultar' => ['pagina' => 'Consulta processual', 'rotulo' => 'Botão Consultar (fundo)', 'padrao' => '#A8A254'],
        'processos.form.bloco_identificacao' => ['pagina' => 'Processos', 'rotulo' => 'Identificação (fundo)', 'padrao' => '#FFFFFF'],
        'processos.form.bloco_juizo' => ['pagina' => 'Processos', 'rotulo' => 'Juízo (fundo)', 'padrao' => '#FFFFFF'],
        'processos.form.bloco_responsaveis' => ['pagina' => 'Processos', 'rotulo' => 'Responsáveis (fundo)', 'padrao' => '#FFFFFF'],
        'processos.form.bloco_quem_pode_ver' => ['pagina' => 'Processos', 'rotulo' => 'Quem pode ver (fundo)', 'padrao' => '#FFFFFF'],
        'processos.form.botao_cancelar' => ['pagina' => 'Processos', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.botao_anterior' => ['pagina' => 'Publicações', 'rotulo' => 'Botão ‹ Anterior (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.botao_proxima' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Próxima › (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.botao_voltar_a_lista' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Voltar à lista (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.bloco_processo' => ['pagina' => 'Publicações', 'rotulo' => 'Processo (fundo)', 'padrao' => '#FFFFFF'],
        'publicacoes.ficha.botao_vincular_a_este_processo' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Vincular a este processo (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.botao_vincular' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Vincular (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.ficha.bloco_tratar' => ['pagina' => 'Publicações', 'rotulo' => 'Tratar (fundo)', 'padrao' => '#FFFFFF'],
        'relatorios.show.botao_ver' => ['pagina' => 'Relatórios', 'rotulo' => 'Botão Ver (fundo)', 'padrao' => '#A8A254'],
        'tarefas.form.bloco_vinculo' => ['pagina' => 'Tarefas', 'rotulo' => 'Vínculo (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.form.bloco_responsaveis' => ['pagina' => 'Tarefas', 'rotulo' => 'Responsáveis (fundo)', 'padrao' => '#FFFFFF'],
        'tarefas.form.botao_cancelar' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Cancelar (fundo)', 'padrao' => '#A8A254'],
        'usuarios.form.botao_salvar' => ['pagina' => 'Usuários', 'rotulo' => 'Botão Salvar (fundo)', 'padrao' => '#A8A254'],
        'usuarios.form.bloco_ficha_de_cadastro' => ['pagina' => 'Usuários', 'rotulo' => 'Ficha de cadastro (fundo)', 'padrao' => '#FFFFFF'],
        'usuarios.form.botao_abrir_ficha' => ['pagina' => 'Usuários', 'rotulo' => 'Botão Abrir ficha (fundo)', 'padrao' => '#A8A254'],
        'usuarios.form.bloco_remover_usuario' => ['pagina' => 'Usuários', 'rotulo' => 'Remover usuário (fundo)', 'padrao' => '#FFFFFF'],
        'usuarios.pastas.bloco_pastas_liberadas' => ['pagina' => 'Usuários', 'rotulo' => 'Pastas liberadas (fundo)', 'padrao' => '#FFFFFF'],
        'usuarios.pastas.bloco_liberar_uma_pasta' => ['pagina' => 'Usuários', 'rotulo' => 'Liberar uma pasta (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.aparencia.bloco_temas_oferecidos' => ['pagina' => 'Aparência', 'rotulo' => 'Temas oferecidos (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.aparencia.botao_salvar_temas_oferecidos' => ['pagina' => 'Aparência', 'rotulo' => 'Botão Salvar temas oferecidos (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.aparencia.bloco_tema_padrao_do_escritorio' => ['pagina' => 'Aparência', 'rotulo' => 'Tema padrão do escritório (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.aparencia.bloco_temas' => ['pagina' => 'Aparência', 'rotulo' => 'Temas (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.aparencia.botao_aplicar_tema' => ['pagina' => 'Aparência', 'rotulo' => 'Botão Aplicar tema (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.aparencia.bloco_cores_dos_itens' => ['pagina' => 'Aparência', 'rotulo' => 'Cores dos itens (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.aparencia.botao_salvar_no_tema_dashboard' => ['pagina' => 'Aparência', 'rotulo' => 'Botão Salvar no tema Dashboard (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.aparencia.bloco_cores_da_agenda' => ['pagina' => 'Aparência', 'rotulo' => 'Cores da agenda (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.caixas_email.botao_salvar_caixa' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Salvar caixa (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.caixas_email.botao_testar_conexao_imap_e_smtp' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Testar conexão (IMAP e SMTP) (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.caixas_email.bloco_nova_caixa' => ['pagina' => 'Configurações', 'rotulo' => 'Nova caixa (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.caixas_email.botao_cadastrar_caixa' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Cadastrar caixa (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.caixas_email.bloco_novo_alias' => ['pagina' => 'Configurações', 'rotulo' => 'Novo alias (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.caixas_email.botao_cadastrar_alias' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Cadastrar alias (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.correcoes_astrea.botao_ver_previa' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Ver prévia (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.email_transacional.botao_enviar_e_mail_de_teste_para_mim' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Enviar e-mail de teste para mim (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.feriados.botao_cadastrar' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Cadastrar (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.financeiro.bloco_pasta_dos_extratos_e_lancamentos' => ['pagina' => 'Configurações', 'rotulo' => 'Pasta dos extratos e lançamentos (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.financeiro.botao_gerar_agora_mes_anterior' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Gerar agora (mês anterior) (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.financeiro.bloco_caixas' => ['pagina' => 'Configurações', 'rotulo' => 'Caixas (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.financeiro.botao_restaurar' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Restaurar (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.financeiro.bloco_regras_de_rateio' => ['pagina' => 'Configurações', 'rotulo' => 'Regras de rateio (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.financeiro.bloco_webhook' => ['pagina' => 'Configurações', 'rotulo' => 'Webhook (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.financeiro.bloco_mercado_pago' => ['pagina' => 'Configurações', 'rotulo' => 'Mercado Pago (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.retencoes.bloco_nova_regra_de_retencao' => ['pagina' => 'Configurações', 'rotulo' => 'Nova regra de retenção (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.fluxos.botao_criar_fluxo' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Criar fluxo (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.importacao_astrea.bloco_importar_do_astrea' => ['pagina' => 'Configurações', 'rotulo' => 'Importar do Astrea (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.importacao_astrea.bloco_exportar_banco_do_holocron' => ['pagina' => 'Configurações', 'rotulo' => 'Exportar banco do Holocron (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.importacao_astrea.botao_exportar_banco' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Exportar banco (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.importacao_astrea.botao_exportar_sistema_completo' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Exportar sistema completo (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.importacao_astrea.bloco_limpar_banco_de_dados' => ['pagina' => 'Configurações', 'rotulo' => 'Limpar banco de dados (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.importacao_astrea.bloco_dados_por_area' => ['pagina' => 'Configurações', 'rotulo' => 'Dados por área (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.integracoes.botao_testar_drive' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Testar Drive (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.integracoes.botao_fazer_backup_agora' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Fazer backup agora (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.listas.bloco_excluidos' => ['pagina' => 'Configurações', 'rotulo' => 'Excluídos (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.listas.botao_restaurar' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Restaurar (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.modelos_documento.bloco_modelos_cadastrados' => ['pagina' => 'Configurações', 'rotulo' => 'Modelos cadastrados (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.modelos_documento.bloco_campos_disponiveis' => ['pagina' => 'Configurações', 'rotulo' => 'Campos disponíveis (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.oabs.botao_limpar_filtros' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Limpar filtros (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.oabs.botao_incluir_na_pesquisa' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Incluir na pesquisa (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.oabs.botao_incluir' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Incluir (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.oabs.botao_salvar' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Salvar (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.bloco_conta' => ['pagina' => 'Configurações', 'rotulo' => 'Conta (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.onedrive.botao_conectar_ao_onedrive' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Conectar ao OneDrive (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.botao_raiz_item_id_trocar_a_pasta_raiz_escolher_a_pasta_raiz' => ['pagina' => 'Configurações', 'rotulo' => 'Botão raiz_item_id ? \'Trocar a pasta raiz\' : \'Escolher a pasta raiz\' }} (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.botao_modelos_item_id_trocar_a_pasta_de_modelos_escolher_a_pasta_de_modelos' => ['pagina' => 'Configurações', 'rotulo' => 'Botão modelos_item_id ? \'Trocar a pasta de modelos\' : \'Escolher a pasta de modelos\' }} (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.botao_conectar_de_novo' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Conectar de novo (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.bloco_escolher_a_pasta_do_financeiro' => ['pagina' => 'Configurações', 'rotulo' => 'Escolher a pasta do financeiro (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.onedrive.botao_usar_esta_pasta' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Usar esta pasta (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.bloco_pastas_das_areas' => ['pagina' => 'Configurações', 'rotulo' => 'Pastas das áreas (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.onedrive.botao_salvar_as_pastas_das_areas' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Salvar as pastas das áreas (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.bloco_proximo_numero_das_pastas' => ['pagina' => 'Configurações', 'rotulo' => 'Próximo número das pastas (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.onedrive.botao_salvar' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Salvar (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.onedrive.bloco_clientes_antigos' => ['pagina' => 'Configurações', 'rotulo' => 'Clientes antigos (fundo)', 'padrao' => '#FFFFFF'],
        'configuracoes.onedrive.botao_conferir_clientes_e_pastas' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Conferir clientes e pastas (fundo)', 'padrao' => '#A8A254'],
        'configuracoes.permissoes.botao_salvar_permissoes' => ['pagina' => 'Configurações', 'rotulo' => 'Botão Salvar permissões (fundo)', 'padrao' => '#A8A254'],
        'processos.ficha.bloco_trocas_pendentes_do_datajud' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Trocas pendentes do DataJud (fundo)', 'padrao' => '#FFFFFF'],
        'processos.ficha.botao_registrar_andamento' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Botão Registrar andamento (fundo)', 'padrao' => '#A8A254'],
        'processos.ficha.bloco_prazos' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Prazos (fundo)', 'padrao' => '#FFFFFF'],
        'processos.ficha.bloco_audiencias' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Audiências (fundo)', 'padrao' => '#FFFFFF'],
        'processos.ficha.botao_nova_tarefa' => ['pagina' => 'Ficha do processo', 'rotulo' => 'Botão Nova tarefa (fundo)', 'padrao' => '#A8A254'],
        'contatos.lista.botao_buscar' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'contatos.lista.botao_imprimir' => ['pagina' => 'Clientes e contatos', 'rotulo' => 'Botão Imprimir (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.lista.botao_buscar' => ['pagina' => 'Atendimentos', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'atendimentos.lista.bloco_em_aberto_compromissos_sem_atendimento_registrado' => ['pagina' => 'Atendimentos', 'rotulo' => 'Em aberto: compromissos sem atendimento registrado (fundo)', 'padrao' => '#FFFFFF'],
        'publicacoes.lista.botao_buscar' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'publicacoes.lista.botao_limpar_filtros' => ['pagina' => 'Publicações', 'rotulo' => 'Botão Limpar filtros (fundo)', 'padrao' => '#A8A254'],
        'notificacoes.lista.bloco_lembretes_a_clientes_nao_enviados' => ['pagina' => 'Notificações', 'rotulo' => 'Lembretes a clientes não enviados (fundo)', 'padrao' => '#FFFFFF'],
        'notificacoes.lista.botao_marcar_todas_como_lidas' => ['pagina' => 'Notificações', 'rotulo' => 'Botão Marcar todas como lidas (fundo)', 'padrao' => '#A8A254'],
        'prazos.lista.botao_buscar' => ['pagina' => 'Prazos e audiências', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'agenda.lista.botao_filtrar' => ['pagina' => 'Agenda', 'rotulo' => 'Botão Filtrar (fundo)', 'padrao' => '#A8A254'],
        'usuarios.lista.botao_buscar' => ['pagina' => 'Usuários', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'mensagens.lista.botao_buscar' => ['pagina' => 'Mensagens', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'processos.lista.botao_buscar' => ['pagina' => 'Processos', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
        'tarefas.lista.botao_lista' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Lista (fundo)', 'padrao' => '#A8A254'],
        'tarefas.lista.botao_quadro' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Quadro (fundo)', 'padrao' => '#A8A254'],
        'tarefas.lista.botao_buscar' => ['pagina' => 'Tarefas', 'rotulo' => 'Botão Buscar (fundo)', 'padrao' => '#A8A254'],
    ];

    /**
     * Partes de um item que têm cor própria: fundo (padrão), hover (passar o mouse) e ativo (botão marcado).
     * Chave salva: "item" para o fundo e "item#hover" ou "item#ativo" para as outras.
     */
    public const PARTES = ['fundo', 'hover', 'ativo', 'borda'];

    /**
     * Partes que a tela oferece para o item: botões têm também o estado ativo.
     *
     * @return list<string>
     */
    public static function partesDo(string $item): array
    {
        return str_contains($item, 'botao') ? self::PARTES : ['fundo', 'hover', 'borda'];
    }

    public static function chave(string $item, string $parte): string
    {
        return $parte === 'fundo' ? $item : "{$item}#{$parte}";
    }

    /**
     * @return array{0: string, 1: string}|null [item, parte] quando a chave é válida
     */
    private static function separar(string $chave): ?array
    {
        [$item, $parte] = array_pad(explode('#', $chave, 2), 2, 'fundo');

        return array_key_exists($item, self::ITENS) && in_array($parte, self::PARTES, true) ? [$item, $parte] : null;
    }

    /**
     * Cores salvas por tema: [tema => [chave => #hex]]. Valores antigos (uma lista só, do tema Dashboard) são lidos como Dashboard.
     *
     * @return array<string, array<string, string>>
     */
    public static function porTema(): array
    {
        $bruto = collect(EscritorioDados::atual()->personalizacoes ?? []);

        // Formato antigo: chaves de itens direto na raiz, valendo para o tema Dashboard.
        if ($bruto->keys()->intersect(array_keys(self::ITENS))->isNotEmpty()) {
            $bruto = collect(['dashboard' => $bruto->all()]);
        }

        return $bruto
            ->filter(fn ($itens, $tema): bool => is_string($tema) && is_array($itens))
            ->map(fn (array $itens): array => collect($itens)
                ->filter(fn ($valor, $chave): bool => is_string($chave) && self::separar($chave) !== null && is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1)
                ->map(fn (string $valor): string => strtoupper($valor))
                ->all())
            ->all();
    }

    /**
     * Cores de um tema, só com chaves conhecidas e valores hexadecimais.
     *
     * @return array<string, string>
     */
    public static function doTema(string $tema): array
    {
        return self::porTema()[$tema] ?? [];
    }

    /**
     * Salva as cores de um tema. Valor vazio ou ausente apaga a parte (volta ao padrão do sistema ou ao tema).
     *
     * @param  array<string, mixed>  $valores
     */
    public static function salvar(string $tema, array $valores): void
    {
        $escritorio = EscritorioDados::atual();
        $todos = self::porTema();

        $todos[$tema] = collect($valores)
            ->filter(fn ($valor, $chave): bool => is_string($chave) && self::separar($chave) !== null && is_string($valor) && $valor !== '')
            ->map(fn (string $valor): string => strtoupper($valor))
            ->all();

        $escritorio->personalizacoes = $todos;
        $escritorio->save();
    }

    /**
     * Bloco de CSS que aplica as cores salvas para o tema informado. Vazio quando o tema não tem cores de itens.
     */
    public static function css(?string $tema): string
    {
        if ($tema === null) {
            return '';
        }

        $regras = [];

        foreach (self::doTema($tema) as $chave => $valor) {
            [$item, $parte] = self::separar($chave);
            $base = "html[data-tema='{$tema}'] [data-personalizavel='{$item}']";

            $seletor = match ($parte) {
                'hover' => "{$base}:hover",
                'ativo' => "{$base}[aria-pressed='true'], {$base}[aria-current], {$base}[aria-selected='true'], {$base}.is-active",
                'borda' => $base,
                default => $base,
            };

            $propriedade = $parte === 'borda' ? "border: 1px solid {$valor} !important;" : "background-color: {$valor} !important;";
            $regras[] = "{$seletor} { {$propriedade} }";
        }

        return implode(' ', $regras);
    }

    /**
     * Remove todas as partes salvas de um item em um tema, que voltam ao padrão do sistema.
     */
    public static function restaurar(string $tema, string $item): void
    {
        $escritorio = EscritorioDados::atual();
        $todos = self::porTema();

        foreach (self::PARTES as $parte) {
            unset($todos[$tema][self::chave($item, $parte)]);
        }

        $escritorio->personalizacoes = $todos;
        $escritorio->save();
    }
}
