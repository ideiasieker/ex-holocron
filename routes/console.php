<?php

use Illuminate\Support\Facades\Schedule;

// Atraso de tarefa ou prazo bloqueia honorários (D20). Todo dia às 7h (horário de Brasília).
Schedule::command('honorarios:verificar-atrasos')
    ->dailyAt('07:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping()
    ->onOneServer();
