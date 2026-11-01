<?php

use Illuminate\Support\Facades\Schedule;

// Atraso de tarefa ou prazo bloqueia honorários (D20). Todo dia às 7h (horário de Brasília).
Schedule::command('honorarios:verificar-atrasos')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();

// Atendimento virtual sem gravação: aviso ao administrador depois de 2 dias úteis (D-80, D-85).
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
