<?php

use App\Http\Controllers\AgendaAssinaturaController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ArquivoController;
use App\Http\Controllers\AtendimentoController;
use App\Http\Controllers\AtendimentoFichaController;
use App\Http\Controllers\AudienciaController;
use App\Http\Controllers\Auth\AlterarSenhaController;
use App\Http\Controllers\Auth\DoisFatoresController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarSenhaController;
use App\Http\Controllers\Auth\RedefinirSenhaController;
use App\Http\Controllers\Auth\SegurancaController;
use App\Http\Controllers\BuscaGlobalController;
use App\Http\Controllers\CofreTotpController;
use App\Http\Controllers\Configuracoes\AuthenticatorController;
use App\Http\Controllers\Configuracoes\CaixaEmailController;
use App\Http\Controllers\Configuracoes\CofreTotpRelatorioController;
use App\Http\Controllers\Configuracoes\ConfiguracaoEmailController;
use App\Http\Controllers\Configuracoes\CorrecoesAstreaController;
use App\Http\Controllers\Configuracoes\DadosAreaController;
use App\Http\Controllers\Configuracoes\DisparosEmailController;
use App\Http\Controllers\Configuracoes\EscritorioConfiguracaoController;
use App\Http\Controllers\Configuracoes\FinanceiroConfiguracaoController;
use App\Http\Controllers\Configuracoes\GoogleConexaoController;
use App\Http\Controllers\Configuracoes\ImportacaoAstreaController;
use App\Http\Controllers\Configuracoes\ListaAuxiliarController;
use App\Http\Controllers\Configuracoes\ModeloDocumentoController;
use App\Http\Controllers\Configuracoes\OabMonitoradaController;
use App\Http\Controllers\Configuracoes\OneDriveController;
use App\Http\Controllers\Configuracoes\PermissoesController;
use App\Http\Controllers\Configuracoes\SistemaController;
use App\Http\Controllers\Configuracoes\TestemunhasController;
use App\Http\Controllers\ConsultaProcessualController;
use App\Http\Controllers\ContatoController;
use App\Http\Controllers\ContatoFotoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\DeclaracaoController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EmConstrucaoController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\FinanceiroEstagiarioController;
use App\Http\Controllers\FinanceiroRetencaoController;
use App\Http\Controllers\FinanceiroTransferenciaController;
use App\Http\Controllers\HonorarioExitoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MensagemController;
use App\Http\Controllers\ModeloMensagemController;
use App\Http\Controllers\NomesDuplicadosController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\PerfilDadosController;
use App\Http\Controllers\PerfilEmailsController;
use App\Http\Controllers\PrazoAudienciaController;
use App\Http\Controllers\PrazoController;
use App\Http\Controllers\ProcessoController;
use App\Http\Controllers\ProcessoFichaController;
use App\Http\Controllers\ProcessoRapidoController;
use App\Http\Controllers\PublicacaoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\RemarcacaoController;
use App\Http\Controllers\SugestoesBuscaController;
use App\Http\Controllers\TarefaAcaoController;
use App\Http\Controllers\TarefaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\UsuarioDoisFatoresController;
use App\Http\Controllers\UsuarioPastasController;
use App\Services\AreasHolocron;
use App\Support\ListasAuxiliares;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->name('login.store');

    Route::get('/esqueci-a-senha', [RecuperarSenhaController::class, 'create'])->name('password.request');
    Route::post('/esqueci-a-senha', [RecuperarSenhaController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/redefinir-senha/{token}', [RedefinirSenhaController::class, 'create'])->name('password.reset');
    Route::post('/redefinir-senha', [RedefinirSenhaController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

// Assinatura da Agenda no Google Agenda: sem login, pela chave secreta (D57). Ligada só em produção.
Route::get('/agenda/assinatura/{chave}.ics', [AgendaAssinaturaController::class, 'feed'])
    ->where('chave', '[A-Za-z0-9]{48}')
    ->middleware('throttle:60,1')
    ->name('agenda.assinatura');

Route::middleware('auth')->group(function () {
    // Authenticator: gera o código de uma conta visível (ícone da topbar, D63).
    Route::post('/cofre-totp/{conta}/codigo', [CofreTotpController::class, 'codigo'])->name('cofre-totp.codigo');
    Route::post('/cofre-totp/{conta}/copia', [CofreTotpController::class, 'copia'])->name('cofre-totp.copia');
    Route::get('/configuracoes/authenticator/relatorio', [CofreTotpRelatorioController::class, 'index'])->middleware('can:administrar-cofre-totp')->name('configuracoes.authenticator.relatorio');

    // Meus e-mails: pessoais, com ou sem cópia das notificações (qualquer usuário, para si mesmo).
    Route::prefix('/perfil/emails')->name('perfil.emails.')->controller(PerfilEmailsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/comunicacao/limpar', 'limparComunicacao')->name('comunicacao.limpar');
        Route::post('/{email}/comunicacao', 'definirComunicacao')->whereNumber('email')->name('comunicacao');
        Route::post('/{email}/copia', 'alternarCopia')->whereNumber('email')->name('copia');
        Route::post('/{email}/excluir', 'excluir')->whereNumber('email')->name('excluir');
    });

    // Meus dados: cadastro, foto e senha do próprio usuário.
    Route::prefix('/perfil')->name('perfil.')->controller(PerfilDadosController::class)->group(function () {
        Route::get('/dados', 'edit')->name('dados');
        Route::put('/dados', 'update')->name('dados.update');
        Route::post('/foto', 'salvarFoto')->name('foto.store');
        Route::delete('/foto', 'removerFoto')->name('foto.destroy');
        Route::get('/foto/{usuario}', 'foto')->name('foto.show');
    });

    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');

    // Verificação em duas etapas: liberadas pelo middleware ExigirDoisFatores.
    Route::prefix('dois-fatores')->name('dois-fatores.')->controller(DoisFatoresController::class)->group(function () {
        Route::get('/configurar', 'configurar')->name('configurar');
        Route::post('/configurar', 'ativar')->name('ativar');
        Route::get('/codigos-de-recuperacao', 'codigos')->name('codigos');
        Route::get('/verificar', 'verificar')->name('verificar');
        Route::post('/verificar', 'confirmar')->name('confirmar');
    });

    Route::get('/', InicioController::class)->name('inicio');
    Route::get('/em-construcao/{item}', EmConstrucaoController::class)->name('em-construcao');

    // Topbar (tarefa D2): busca global e notificações.
    Route::get('/busca', BuscaGlobalController::class)->middleware('throttle:120,1')->name('busca');
    Route::get('/busca/resultados', [BuscaGlobalController::class, 'resultados'])->middleware('throttle:120,1')->name('busca.resultados');
    Route::get('/notificacoes', [NotificacaoController::class, 'index'])->name('notificacoes.index');
    Route::get('/notificacoes/{notificacao}', [NotificacaoController::class, 'mostrar'])->name('notificacoes.show');
    Route::post('/notificacoes/lidas', [NotificacaoController::class, 'marcarTodasComoLidas'])->name('notificacoes.lidas');
    Route::post('/notificacoes/{notificacao}/lida', [NotificacaoController::class, 'lida'])->name('notificacoes.lida');
    Route::post('/notificacoes/{notificacao}/nao-lida', [NotificacaoController::class, 'naoLida'])->name('notificacoes.nao_lida');
    Route::post('/notificacoes/{notificacao}/arquivar', [NotificacaoController::class, 'arquivar'])->name('notificacoes.arquivar');
    Route::post('/notificacoes/lembretes/{lembrete}/reenviar', [NotificacaoController::class, 'reenviarLembrete'])->name('notificacoes.lembretes.reenviar');
    Route::post('/notificacoes/{notificacao}/desarquivar', [NotificacaoController::class, 'desarquivar'])->name('notificacoes.desarquivar');

    // Mensagens internas (bloco G)
    // Modelos de mensagem com texto formatado (editor WYSIWYG): só quem edita configurações altera.
    Route::middleware('can:configuracoes.editar')->prefix('/mensagens/modelos')->name('mensagens.modelos.')->controller(ModeloMensagemController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/novo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{modelo}/editar', 'edit')->whereNumber('modelo')->name('edit');
        Route::put('/{modelo}', 'update')->whereNumber('modelo')->name('update');
    });

    Route::prefix('/mensagens')->name('mensagens.')->controller(MensagemController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nova', 'create')->name('create');
        Route::get('/anexos/{anexo}', 'baixarAnexoInterno')->whereNumber('anexo')->name('anexo');
        Route::get('/email/novo', 'novoEmail')->name('email.novo');
        Route::get('/email/anexos-onedrive', 'anexosOneDrive')->name('email.anexos');
        Route::get('/email/anexos-onedrive/pastas', 'pastasOneDrive')->name('email.anexos.pastas');
        Route::post('/email/anexos-onedrive/enviar', 'enviarParaOneDrive')->name('email.anexos.enviar');
        Route::get('/usuarios', 'buscarUsuarios')->name('usuarios.buscar');
        Route::get('/pessoa/{pessoa}', 'pessoa')->name('pessoa');
        Route::post('/email/documento', 'uploadDocumento')->name('email.documento');
        Route::post('/email', 'enviarEmail')->name('email.enviar');
        Route::post('/email/{email}/excluir', 'excluirEmail')->name('email.excluir');
        Route::post('/email/{email}/restaurar', 'restaurarEmail')->withTrashed()->name('email.restaurar');
        Route::get('/email/{email}', 'verEmail')->withTrashed()->name('email.show');
        Route::post('/email/{email}/vincular', 'vincularEmail')->name('email.vincular');
        Route::post('/', 'store')->middleware('throttle:60,1')->name('store');
        Route::get('/{mensagem}', 'show')->name('show');
        Route::post('/{mensagem}/responder', 'responder')->middleware('throttle:60,1')->name('responder');
        Route::post('/{mensagem}/incluir', 'incluir')->middleware('throttle:60,1')->name('incluir');
        Route::post('/{mensagem}/vincular', 'vincular')->name('vincular');
    });

    // Documentos (bloco G)
    Route::get('/documentos/modelos', [DocumentoController::class, 'modelos'])->name('documentos.modelos');
    Route::get('/documentos/modelos/itens', [DocumentoController::class, 'modelosItens'])->name('documentos.modelos.itens');
    Route::get('/documentos/em-breve/{item}', [DocumentoController::class, 'posterior'])->name('documentos.posterior');

    // Relatórios (bloco F): o acesso de cada um é conferido no controller (D45).
    Route::get('/relatorios/nomes-duplicados', [NomesDuplicadosController::class, 'index'])->name('relatorios.nomes_duplicados');
    Route::get('/relatorios/{relatorio}', [RelatorioController::class, 'show'])->name('relatorios.show');

    // Financeiro (bloco D)
    Route::middleware('can:financeiro.acessar')->prefix('/financeiro')->name('financeiro.')->controller(FinanceiroController::class)->group(function () {
        Route::get('/lancamentos', 'lancamentos')->name('lancamentos');
        Route::get('/lancamentos/novo', 'novo')->name('lancamentos.novo');
        Route::post('/lancamentos', 'store')->name('lancamentos.store');
        Route::get('/lancamentos/{lancamento}', 'show')->name('lancamentos.show');
        Route::get('/recibos', 'recibos')->name('recibos');
        Route::get('/lancamentos/{lancamento}/recibo', 'recibo')->name('lancamentos.recibo');
        Route::post('/lancamentos/{lancamento}/informar', 'informar')->name('lancamentos.informar');
        Route::post('/lancamentos/{lancamento}/pagar', 'pagar')->name('lancamentos.pagar');
        Route::post('/lancamentos/{lancamento}/regra', 'regra')->name('lancamentos.regra');
        Route::get('/honorarios', 'honorarios')->name('honorarios');
        Route::post('/honorarios/{linha}/pagar', 'pagarHonorario')->name('honorarios.pagar');
        Route::get('/regras/nova', 'novaRegra')->name('regras.nova');
        Route::post('/regras', 'salvarRegra')->name('regras.store');
        Route::get('/regras/{regra}/editar', 'editarRegra')->name('regras.editar');
        Route::get('/retencoes', [FinanceiroRetencaoController::class, 'index'])->name('retencoes.index');
        Route::post('/retencoes', [FinanceiroRetencaoController::class, 'store'])->name('retencoes.store');
        Route::put('/retencoes/{regra}', [FinanceiroRetencaoController::class, 'update'])->whereNumber('regra')->name('retencoes.update');
        Route::post('/retencoes/{regra}/excluir', [FinanceiroRetencaoController::class, 'excluir'])->whereNumber('regra')->name('retencoes.excluir');
        Route::put('/regras/{regra}', 'salvarRegra')->name('regras.update');
        Route::get('/livro-caixa', 'livroCaixa')->name('livro-caixa');
        Route::get('/estagiarios', [FinanceiroEstagiarioController::class, 'index'])->name('estagiarios');
        Route::post('/bloqueios/{bloqueio}/liberar', 'liberarBloqueio')->name('bloqueios.liberar');
    });
    // Transferências entre caixas: quem acessa o financeiro solicita; o administrador aprova ou recusa.
    Route::middleware('can:financeiro.acessar')->prefix('/financeiro/transferencias')->name('financeiro.transferencias.')
        ->controller(FinanceiroTransferenciaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{transferencia}/aprovar', 'aprovar')->name('aprovar');
            Route::post('/{transferencia}/recusar', 'recusar')->name('recusar');
        });

    // Contatos e Clientes (Fase 3, bloco A). Módulo aberto: todos os perfis entram (D35).
    Route::middleware('can:contatos.acessar')->group(function () {
        Route::get('/contatos/buscar', [ContatoController::class, 'buscar'])->middleware('throttle:120,1')->name('contatos.buscar');
        Route::resource('contatos', ContatoController::class);
        Route::controller(ContatoFotoController::class)->group(function (): void {
            Route::get('/contatos/{contato}/foto', 'show')->name('contatos.foto.show');
            Route::post('/contatos/{contato}/foto', 'store')->name('contatos.foto.store');
            Route::delete('/contatos/{contato}/foto', 'destroy')->name('contatos.foto.destroy');
        });
    });
    Route::get('/clientes', [ContatoController::class, 'clientes'])->name('clientes.index');

    // Documentos › Arquivos no OneDrive (D02; D58). Sem exclusão: só envio e sobrescrita.
    Route::middleware('can:documentos.acessar')->prefix('/arquivos')->name('arquivos.')->controller(ArquivoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/baixar', 'baixar')->name('baixar');
        Route::get('/versoes', 'versoes')->name('versoes');
        Route::get('/detalhes', 'detalhes')->name('detalhes');
        Route::get('/compartilhamento-lote', 'compartilhamentoLote')->name('compartilhamento-lote');
        Route::get('/abrir', 'abrir')->name('abrir');
        Route::get('/pastas', 'pastas')->name('pastas');
        Route::post('/mover', 'mover')->name('mover');
        Route::post('/mover-lote', 'moverLote')->name('mover-lote');
        Route::post('/copiar-lote', 'copiarLote')->name('copiar-lote');
        Route::post('/renomear', 'renomear')->name('renomear');
        Route::post('/nova-pasta', 'novaPasta')->name('nova-pasta');
        Route::post('/nova-pasta-json', 'pastaJson')->name('nova-pasta-json');
        Route::get('/compartilhar', 'compartilhar')->name('compartilhar');
        Route::post('/compartilhar', 'criarCompartilhamento')->middleware('throttle:30,1')->name('compartilhar.criar');
        Route::post('/compartilhar/desativar', 'desativarCompartilhamento')->name('compartilhar.desativar');
        Route::post('/envio', 'sessao')->middleware('throttle:60,1')->name('sessao');
        Route::post('/envio/concluido', 'concluido')->name('concluido');
        Route::post('/pasta', 'criarPasta')->name('pasta');
        Route::post('/associar', 'associar')->name('associar');
        Route::post('/associadas/{pasta}/atual', 'tornarAtual')->name('associadas.atual');
        Route::delete('/associadas/{pasta}', 'desassociar')->name('associadas.desassociar');
    });

    // Agenda (Fase 3, bloco C3).
    Route::middleware('can:agenda.acessar')->group(function () {
        Route::get('/agenda', AgendaController::class)->name('agenda.index');
        Route::post('/agenda/assinatura', [AgendaAssinaturaController::class, 'gerar'])->name('agenda.assinatura.gerar');
        Route::delete('/agenda/assinatura', [AgendaAssinaturaController::class, 'revogar'])->name('agenda.assinatura.revogar');
        Route::resource('eventos', EventoController::class)->except(['index']);
        Route::patch('/eventos/{evento}/situacao', [EventoController::class, 'situacao'])->name('eventos.situacao');
    });

    // Prazos e Audiências (Fase 3, bloco C2).
    Route::middleware('can:prazos_audiencias.acessar')->group(function () {
        Route::get('/prazos-e-audiencias', PrazoAudienciaController::class)->name('prazos-audiencias.index');

        Route::resource('prazos', PrazoController::class)->only(['create', 'store', 'show', 'destroy']);
        Route::patch('/prazos/{prazo}/estado', [PrazoController::class, 'estado'])->name('prazos.estado');
        Route::post('/prazos/{prazo}/remarcar', [PrazoController::class, 'remarcar'])->name('prazos.remarcar');

        Route::resource('audiencias', AudienciaController::class)->only(['create', 'store', 'show', 'update', 'destroy']);
        Route::post('/audiencias/{audiencia}/resultado', [AudienciaController::class, 'resultado'])->name('audiencias.resultado');
        Route::post('/audiencias/{audiencia}/remarcar', [AudienciaController::class, 'remarcar'])->name('audiencias.remarcar');
        Route::post('/audiencias/{audiencia}/tarefas', [AudienciaController::class, 'criarTarefas'])->name('audiencias.tarefas');

        Route::post('/remarcacoes/{solicitacao}/decidir', RemarcacaoController::class)->whereNumber('solicitacao')->name('remarcacoes.decidir');
    });

    // Tarefas (Fase 3, bloco C1).
    Route::middleware('can:tarefas.acessar')->group(function () {
        Route::resource('tarefas', TarefaController::class);

        Route::prefix('/tarefas/{tarefa}')->name('tarefas.')->controller(TarefaAcaoController::class)->group(function () {
            Route::post('/feita', 'feita')->name('feita');
            Route::post('/responsaveis', 'responsaveis')->name('responsaveis');
            Route::post('/etiquetas', 'etiquetas')->name('etiquetas');
            Route::post('/reagendar', 'reagendar')->name('reagendar');
            Route::post('/excluir-definitivamente', 'excluirDefinitivamente')->name('excluir-definitivamente');
            Route::post('/pendente', 'pendente')->name('pendente');
            Route::post('/concluir', 'concluir')->name('concluir');
            Route::post('/reabrir', 'reabrir')->name('reabrir');
            Route::post('/comentarios', 'comentar')->name('comentarios.store');
            Route::post('/anexos', 'anexar')->name('anexos.store');
            Route::post('/anexos/onedrive', 'anexarDoOneDrive')->name('anexos.onedrive');
        });
    });

    // Atendimento (Fase 3, bloco B1).
    Route::middleware('can:atendimento.acessar')->group(function () {
        Route::get('/atendimentos/buscar', [AtendimentoController::class, 'buscar'])->middleware('throttle:120,1')->name('atendimentos.buscar');
        Route::resource('atendimentos', AtendimentoController::class);
        Route::get('/atendimentos/{atendimento}/converter', [AtendimentoController::class, 'converter'])->name('atendimentos.converter');

        Route::prefix('/atendimentos/{atendimento}')->name('atendimentos.')->controller(AtendimentoFichaController::class)->scopeBindings()->group(function () {
            Route::post('/propostas', 'novaProposta')->name('propostas.store');
            Route::post('/propostas/{proposta}/enviar', 'enviarProposta')->name('propostas.enviar');
            Route::post('/propostas/{proposta}/aceitar', 'aceitarProposta')->name('propostas.aceitar');
            Route::post('/casos', 'abrirOutroCaso')->name('casos.store');
            Route::post('/processos', 'associarProcesso')->name('processos.associar');
            Route::post('/documentos', 'adicionarDocumento')->name('documentos.store');
            Route::patch('/documentos/{documento}', 'atualizarDocumento')->name('documentos.update');
            Route::delete('/documentos/{documento}', 'removerDocumento')->name('documentos.destroy');
            Route::post('/registros', 'adicionarRegistro')->name('registros.store');
            Route::post('/tarefas', 'criarTarefa')->name('tarefas.store');
            Route::post('/processo', 'criarProcesso')->name('processo.store');
        });
    });

    // Publicações (Fase 3, bloco B4).
    Route::middleware('can:publicacoes.acessar')->prefix('/publicacoes')->name('publicacoes.')->controller(PublicacaoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{publicacao}', 'show')->name('show');
        Route::post('/{publicacao}/vincular', 'vincular')->name('vincular');
        Route::post('/{publicacao}/tratar', 'tratar')->name('tratar');
        Route::post('/{publicacao}/descartar', 'descartar')->name('descartar');
        Route::post('/{publicacao}/etiquetas', 'etiquetas')->name('etiquetas');
    });

    // Processos (Fase 3, bloco B3).
    Route::middleware('can:processos.acessar')->group(function () {
        Route::get('/processos/buscar', [ProcessoController::class, 'buscar'])->middleware('throttle:120,1')->name('processos.buscar');
        Route::get('/buscar-sugestoes/{modulo}', [SugestoesBuscaController::class, 'index'])->whereIn('modulo', ['tarefas', 'agenda', 'prazos-audiencias'])->middleware('throttle:120,1')->name('buscar.sugestoes');
        Route::get('/processos/consulta', [ConsultaProcessualController::class, 'index'])->middleware('throttle:60,1')->name('processos.consulta');
        Route::post('/processos/consulta/lote', [ConsultaProcessualController::class, 'lote'])->middleware('throttle:10,1')->name('processos.consulta.lote.store');
        Route::post('/processos/consulta/individual', [ConsultaProcessualController::class, 'individual'])->middleware('throttle:10,1')->name('processos.consulta.individual.store');
        Route::get('/processos/consulta/adicionar', [ProcessoRapidoController::class, 'create'])->name('processos.adicionar.create');
        Route::post('/processos/consulta/adicionar', [ProcessoRapidoController::class, 'store'])->name('processos.adicionar.store');
        Route::get('/processos/consulta/lote/{loteId}', [ConsultaProcessualController::class, 'loteAcompanhar'])->whereUuid('loteId')->name('processos.consulta.lote');
        Route::resource('processos', ProcessoController::class);

        Route::prefix('/processos/{processo}')->name('processos.')->controller(ProcessoFichaController::class)->scopeBindings()->group(function () {
            Route::post('/partes', 'vincular')->name('partes.store');
            Route::delete('/partes/{vinculo}', 'desvincular')->whereNumber('vinculo')->name('partes.destroy');
            Route::post('/advogados', 'adicionarAdvogado')->name('advogados.store');
            Route::delete('/advogados/{advogado}', 'removerAdvogado')->name('advogados.destroy');
            Route::post('/andamentos', 'registrarAndamento')->name('andamentos.store');
            Route::get('/andamentos/{andamento}', 'mostrarAndamento')->whereNumber('andamento')->name('andamentos.show');
            Route::post('/datajud/pendencias/{pendencia}', 'decidirPendenciaDataJud')->name('datajud.pendencia');
            Route::post('/monitoramento', 'alternarVinculoDataJud')->name('monitoramento');
            Route::post('/importante', 'alternarImportante')->name('importante');
            Route::post('/etiquetas', 'etiquetas')->name('etiquetas');
            Route::post('/favorito', 'alternarFavorito')->name('favorito');
            Route::post('/transformar-em-processo', 'transformarEmProcesso')->name('transformar.processo');
            Route::post('/transformar-em-caso', 'transformarEmCaso')->name('transformar.caso');
            Route::post('/vinculos', 'vincularProcesso')->name('vinculos.store');
            Route::delete('/vinculos/{vinculo}', 'desfazerVinculo')->whereNumber('vinculo')->name('vinculos.destroy');
        });
    });

    Route::get('/conta/senha', [AlterarSenhaController::class, 'edit'])->name('senha.edit');
    Route::put('/conta/senha', [AlterarSenhaController::class, 'update'])->name('senha.update');

    Route::get('/conta/seguranca', [SegurancaController::class, 'show'])->name('seguranca');
    Route::post('/conta/seguranca/codigos-de-recuperacao', [SegurancaController::class, 'regenerarCodigos'])->name('seguranca.codigos');

    Route::middleware('can:administrar-usuarios')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/novo', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
        Route::get('/usuarios/{usuario}/pastas', [UsuarioPastasController::class, 'index'])->name('usuarios.pastas');
        Route::post('/usuarios/{usuario}/pastas', [UsuarioPastasController::class, 'store'])->name('usuarios.pastas.liberar');
        Route::delete('/usuarios/{usuario}/pastas/{pastaLiberada}', [UsuarioPastasController::class, 'destroy'])->name('usuarios.pastas.revogar');
        Route::post('/usuarios/{usuario}/dois-fatores/zerar', [UsuarioDoisFatoresController::class, 'zerar'])->name('usuarios.dois-fatores.zerar');
        Route::post('/usuarios/{usuario}/dois-fatores/dispensar', [UsuarioDoisFatoresController::class, 'dispensar'])->name('usuarios.dois-fatores.dispensar');
        Route::post('/usuarios/{usuario}/dois-fatores/exigir', [UsuarioDoisFatoresController::class, 'exigir'])->name('usuarios.dois-fatores.exigir');
    });

    // Configurações > Sistema > Listas: só quem edita Configurações (administrador, D35, D41).
    // Configurações › Integrações: página com as integrações.
    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes')->name('configuracoes.')->controller(SistemaController::class)->group(function () {
        Route::get('/permissoes', [PermissoesController::class, 'index'])->name('permissoes');
        Route::post('/permissoes', [PermissoesController::class, 'salvarPerfis'])->name('permissoes.salvar');
        Route::post('/permissoes/usuario/{usuario}', [PermissoesController::class, 'salvarUsuario'])->name('permissoes.usuario.salvar');
        Route::get('/feriados', 'feriados')->name('feriados');
        Route::post('/feriados', 'salvarFeriado')->name('feriados.salvar');
        Route::delete('/feriados/{feriado}', 'excluirFeriado')->name('feriados.excluir');
        Route::get('/equipes', 'equipes')->name('equipes');
        Route::post('/equipes', 'salvarEquipe')->name('equipes.salvar');
        Route::put('/equipes/{equipe}', 'salvarEquipe')->name('equipes.atualizar');
        Route::get('/fluxos', 'fluxos')->name('fluxos');
        Route::post('/fluxos', 'salvarFluxo')->name('fluxos.salvar');
        Route::post('/fluxos/{regra}/alternar', 'alternarFluxo')->name('fluxos.alternar');
    });
    // Honorário de êxito do processo (lançado quando o mandado de pagamento é informado).
    Route::middleware(['auth', 'can:financeiro.acessar'])->group(function () {
        Route::get('/processos/{processo}/exito', [HonorarioExitoController::class, 'edit'])->name('processos.exito');
        Route::put('/processos/{processo}/exito', [HonorarioExitoController::class, 'update'])->name('processos.exito.update');
    });

    // Declarações avulsas do cliente (hipossuficiência e residência): sem contrato e sem lançamento.
    Route::post('/contatos/{contato}/declaracoes/{modelo}', [DeclaracaoController::class, 'gerar'])
        ->middleware(['auth', 'can:documentos.criar'])->whereNumber('modelo')->name('contatos.declaracoes.gerar');

    // Contratos e procurações: cadastro e registro da assinatura (gera lançamentos no Financeiro).
    Route::middleware(['auth', 'can:financeiro.acessar'])->prefix('/contratos')->name('contratos.')
        ->controller(ContratoController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/novo', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{contrato}/assinatura', 'assinar')->whereNumber('contrato')->name('assinar');
            Route::post('/{contrato}/assinado', 'enviarAssinado')->whereNumber('contrato')->name('assinado.enviar');
            Route::post('/{contrato}/gerar', 'gerar')->whereNumber('contrato')->name('gerar');
            Route::post('/{contrato}/previa', 'previa')->whereNumber('contrato')->name('previa');
            Route::post('/{contrato}/previa/confirmar', 'confirmarPrevia')->whereNumber('contrato')->name('previa.confirmar');
            Route::post('/{contrato}/processos', 'vincularProcesso')->whereNumber('contrato')->name('processos.vincular');
        });

    // Modelos de contrato e procuração (cadastro dos arquivos Word e dos campos).
    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes/modelos-documento')->name('configuracoes.modelos-documento.')
        ->controller(ModeloDocumentoController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{modelo}/alternar', 'alternar')->whereNumber('modelo')->name('alternar');
            Route::get('/{modelo}', 'mostrar')->whereNumber('modelo')->name('mostrar');
            Route::get('/{modelo}/baixar', 'baixar')->whereNumber('modelo')->name('baixar');
            Route::post('/{modelo}/arquivo', 'substituirArquivo')->whereNumber('modelo')->name('substituir');
        });

    // Revisão da importação do Astrea (só administrador; o controller confere).
    // Configurações › Financeiro: pasta dos extratos e lançamentos (só administradores).
    Route::middleware('can:configuracoes.editar')->get('/configuracoes/financeiro', [FinanceiroConfiguracaoController::class, 'index'])->name('configuracoes.financeiro.index');
    Route::middleware('can:configuracoes.editar')->put('/configuracoes/financeiro/datas-pagamento', [FinanceiroConfiguracaoController::class, 'salvarDatasPagamento'])->name('configuracoes.financeiro.datas');
    Route::middleware('can:configuracoes.editar')->post('/configuracoes/financeiro/arquivar', [FinanceiroConfiguracaoController::class, 'arquivar'])->name('configuracoes.financeiro.arquivar');

    // Configurações › Escritório: dados usados como campos nos modelos de documento (só administradores).
    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes/escritorio')->name('configuracoes.escritorio.')
        ->controller(EscritorioConfiguracaoController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'salvar')->name('salvar');
        });

    // Configurações › Escritório › Testemunhas: testemunhas, assinaturas PNG e as duas padrão (Fase 5).
    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes/escritorio/testemunhas')->name('configuracoes.testemunhas.')
        ->group(function () {
            Route::get('/', [TestemunhasController::class, 'index'])->name('index');
            Route::post('/padrao', [TestemunhasController::class, 'salvarPadrao'])->name('padrao');
            Route::post('/{usuario}', [TestemunhasController::class, 'salvarUsuario'])->name('usuario');
        });

    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes/importacao-astrea')->name('configuracoes.importacao-astrea.')
        ->controller(ImportacaoAstreaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/lote', 'aprovarLote')->name('lote');
            Route::post('/{revisao}/aprovar', 'aprovar')->whereNumber('revisao')->name('aprovar');
            Route::post('/{revisao}/revisar', 'revisar')->whereNumber('revisao')->name('revisar');
            Route::get('/banco/exportar', 'exportarBanco')->name('banco.exportar');
            Route::get('/sistema/exportar', 'exportarCompleto')->name('sistema.exportar');
            Route::post('/banco/limpar', 'limparBanco')->name('banco.limpar');
            Route::post('/astrea/importar', 'importarAstrea')->name('astrea.importar');
        });

    // Dados por área: exportar, importar e limpar uma área (só administrador; o controller confere).
    Route::middleware('can:configuracoes.editar')->prefix('/configuracoes/importacao-astrea/areas/{area}')->name('configuracoes.importacao-astrea.areas.')
        ->controller(DadosAreaController::class)->group(function () {
            $areas = implode('|', AreasHolocron::chaves());
            Route::get('/exportar', 'exportar')->where('area', $areas)->name('exportar');
            Route::post('/importar', 'importar')->where('area', $areas)->name('importar');
            Route::post('/limpar', 'limpar')->where('area', $areas)->name('limpar');
        });

    // Aparência é pessoal: qualquer usuário personaliza as próprias cores.
    // Meus pagamentos: cada usuário vê a própria parte, mesmo sem acesso ao módulo Financeiro.
    Route::middleware(['auth', 'can:meus_pagamentos.acessar'])->get('/financeiro/meus-pagamentos', [FinanceiroController::class, 'meusPagamentos'])->name('financeiro.meus-pagamentos');

    Route::middleware('auth')->controller(SistemaController::class)->group(function () {
        Route::get('/configuracoes/aparencia', 'aparencia')->name('configuracoes.aparencia');
        Route::put('/configuracoes/aparencia/painel', 'salvarPainel')->name('configuracoes.aparencia.painel');
        Route::put('/configuracoes/aparencia/agenda', 'salvarCoresAgenda')->name('configuracoes.aparencia.agenda');
        Route::delete('/configuracoes/aparencia/agenda', 'restaurarCoresAgenda')->name('configuracoes.aparencia.agenda.restaurar');
    });

    Route::view('/configuracoes/integracoes', 'configuracoes.integracoes')->middleware('can:configuracoes.editar')->name('configuracoes.integracoes.index');

    // Correções do Astrea: prévia e aplicação do plano aprovado (só administradores).
    Route::middleware('can:configuracoes.editar')->prefix('configuracoes/integracoes/astrea-correcoes')->name('configuracoes.correcoes-astrea.')
        ->controller(CorrecoesAstreaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/analisar', 'analisar')->name('analisar');
            Route::post('/aplicar', 'aplicar')->name('aplicar');
        });

    // Conta Google do escritório (Drive e Meet): conexão e teste (só administradores).
    Route::middleware('can:configuracoes.editar')->prefix('configuracoes/integracoes/google')->name('configuracoes.google.')
        ->controller(GoogleConexaoController::class)->group(function () {
            Route::get('/conectar', 'conectar')->name('conectar');
            Route::get('/retorno', 'retorno')->name('retorno');
            Route::post('/testar', 'testar')->name('testar');
            Route::post('/desconectar', 'desconectar')->name('desconectar');
            Route::post('/backup', 'backupAgora')->name('backup');
        });

    // E-mail transacional do escritório (cópias das notificações): configuração das variáveis (só administradores).
    Route::middleware('can:configuracoes.editar')->prefix('configuracoes/integracoes/email-transacional')->name('configuracoes.email-transacional.')
        ->controller(ConfiguracaoEmailController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'salvar')->name('salvar');
            Route::post('/testar', 'testar')->name('testar');
        });

    // Disparos de e-mail: ligado, destinatários, antecedência e textos de cada tipo automático (só administradores).
    Route::middleware('can:configuracoes.editar')->prefix('configuracoes/integracoes/disparos-email')->name('configuracoes.disparos.')
        ->controller(DisparosEmailController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/modelos', 'criarModelo')->name('modelos.criar');
            Route::post('/modelos/{modelo}/salvar', 'salvarModelo')->name('modelos.salvar');
            Route::post('/modelos/{modelo}/excluir', 'excluirModelo')->name('modelos.excluir');
            Route::post('/imagens', 'enviarImagem')->name('imagens.enviar');
            Route::post('/{tipo}', 'salvar')->name('salvar');
        });

    // Configurações › Authenticator: contas TOTP, chaves e compartilhamento (D63). Só o administrador.
    Route::middleware('can:administrar-cofre-totp')->prefix('configuracoes/authenticator')->name('configuracoes.authenticator.')
        ->controller(AuthenticatorController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/contas', 'store')->name('contas.store');
            Route::post('/contas/{conta}/excluir', 'excluir')->name('contas.excluir');
            Route::post('/contas/{conta}/editar', 'atualizar')->name('contas.atualizar');
            Route::post('/contas/{conta}/compartilhar', 'compartilhar')->name('contas.compartilhar');
            Route::post('/contas/{conta}/compartilhar/{usuario}/remover', 'removerCompartilhamento')->name('contas.descompartilhar');
        });

    // Configurações › Integrações › E-mail: caixas reais e aliases (D28).
    Route::middleware('can:configuracoes.editar')->prefix('configuracoes/integracoes/email')->name('configuracoes.caixas-email.')
        ->controller(CaixaEmailController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/caixas', 'storeCaixa')->name('caixas.store');
            Route::post('/caixas/{caixa}/testar', 'testar')->whereNumber('caixa')->name('caixas.testar');
            Route::post('/caixas/{caixa}/excluir', 'excluirCaixa')->whereNumber('caixa')->name('caixas.excluir');
            Route::post('/aliases/{alias}/excluir', 'excluirAlias')->whereNumber('alias')->name('aliases.excluir');
            Route::put('/caixas/{caixa}', 'updateCaixa')->whereNumber('caixa')->name('caixas.update');
            Route::post('/aliases', 'storeAlias')->name('aliases.store');
            Route::put('/aliases/{alias}', 'updateAlias')->whereNumber('alias')->name('aliases.update');
        });

    // Configurações › Integrações › OneDrive (D02; D58).
    Route::middleware('can:configuracoes.editar')
        ->prefix('configuracoes/integracoes/onedrive')
        ->name('configuracoes.onedrive.')
        ->controller(OneDriveController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/conectar', 'conectar')->name('conectar');
            Route::get('/retorno', 'retorno')->name('retorno');
            Route::post('/raiz', 'raiz')->name('raiz');
            Route::post('/modelos', 'modelos')->name('modelos');
            Route::post('/financeiro', 'financeiro')->name('financeiro');
            Route::put('/areas', 'areas')->name('areas');
            Route::put('/sequencias', 'sequencias')->name('sequencias');
            Route::get('/vincular', 'vincular')->name('vincular');
            Route::post('/vincular', 'associarLote')->name('vincular.associar');
            Route::delete('/', 'desconectar')->name('desconectar');
        });

    // Configurações › Integrações › OABs monitoradas.
    Route::middleware('can:configuracoes.editar')
        ->prefix('configuracoes/integracoes/oabs')
        ->name('configuracoes.integracoes.oabs.')
        ->controller(OabMonitoradaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{oab}', 'update')->whereNumber('oab')->name('update');
            Route::delete('/{oab}', 'destroy')->whereNumber('oab')->name('destroy');
        });

    Route::middleware('can:configuracoes.editar')
        ->prefix('configuracoes/listas')
        ->name('configuracoes.listas.')
        ->controller(ListaAuxiliarController::class)
        ->whereIn('lista', array_keys(ListasAuxiliares::todas()))
        ->group(function () {
            Route::redirect('/', '/configuracoes/listas/areas')->name('inicio');
            Route::get('/{lista}', 'index')->name('index');
            Route::post('/{lista}', 'store')->name('store');
            Route::put('/{lista}/{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('/{lista}/{id}', 'destroy')->whereNumber('id')->name('destroy');
            Route::post('/{lista}/{id}/restaurar', 'restaurar')->whereNumber('id')->name('restaurar');
        });
});
