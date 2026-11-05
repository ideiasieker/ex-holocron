<?php

use App\Jobs\ColetarPublicacoes;
use App\Jobs\ColetarPublicacoesDosProcessos;
use Illuminate\Support\Facades\Schedule;

// Atraso de tarefa ou prazo bloqueia honorários (D20). Todo dia às 7h (horário de Brasília).
Schedule::command('honorarios:verificar-atrasos')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Atendimento virtual sem gravação: aviso ao administrador depois de 2 dias úteis (D-80, D-85).
// Gravações do Meet: procura o link dos atendimentos virtuais recentes a cada 30 minutos.
Schedule::command('atendimentos:buscar-gravacoes')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('atendimentos:avisar-gravacoes')
    ->hourly()
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Prazo vencendo: aviso ao responsável no dia útil anterior (D-27, D-87a). Todo dia às 7h.
Schedule::command('prazos:avisar-vencimentos')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Contrato gerado sem assinatura há mais de 7 dias: aviso ao Atendimento e ao Administrador. Todo dia às 7h.
Schedule::command('contratos:avisar-assinaturas')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// E-mails recebidos nos aliases: busca a cada 5 minutos (D28).
Schedule::command('emails:sincronizar')
    ->everyFiveMinutes()
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Resumo por e-mail às 18h: agenda e audiências de amanhã, e tarefas designadas ainda não enviadas.
Schedule::command('emails:resumo fim-do-dia')
    ->dailyAt('18:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Extratos por caixa e lançamentos do mês anterior, arquivados no OneDrive no dia 1º às 06h.
Schedule::command('financeiro:extratos')
    ->monthlyOn(1, '06:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Lembretes de 24h a clientes externos: a cada 15 minutos, envia o que entrou na janela e ainda não foi enviado.
Schedule::command('clientes:lembretes')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->onOneServer();

// Resumo por e-mail às 07h: tarefas designadas depois das 18h e as publicações do dia.
Schedule::command('emails:resumo manha')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Busca no DJEN a cada 6 horas, às 1h, 7h, 13h e 19h (horário de Brasília), todos os dias.
Schedule::job(new ColetarPublicacoes)
    ->cron('0 1,7,13,19 * * *')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Publicações do DJEN por número CNJ dos processos monitorados (complementa a coleta por OAB), nos mesmos horários.
Schedule::job(new ColetarPublicacoesDosProcessos)
    ->cron('0 1,7,13,19 * * *')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Backup diário do banco para o Drive (02h, horário de Brasília).
Schedule::command('backup:executar')
    ->dailyAt('02:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Consulta automática do DataJud dos processos monitorados: rodadas a cada 15 minutos, só entre 18h e 6h (ver ConsultaAgendadaDataJud).
Schedule::command('datajud:consultar-processos')
    ->everyFifteenMinutes()
    ->between('18:00', '06:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Garantia mensal de honorário: no dia 1º, às 6h, fecha o mês anterior (diferença abaixo do piso).
Schedule::command('financeiro:fechar-garantia')
    ->monthlyOn(1, '06:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Acerto de honorários: todo dia, lança como a pagar as linhas que vencem hoje (a baixa é manual).
Schedule::command('financeiro:gerar-acerto')
    ->dailyAt('06:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();
