<?php

use App\Http\Controllers\Auth\AlterarSenhaController;
use App\Http\Controllers\Auth\DoisFatoresController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarSenhaController;
use App\Http\Controllers\Auth\RedefinirSenhaController;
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

Route::middleware('auth')->group(function () {
    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');

    // Verificação em duas etapas: liberadas pelo middleware ExigirDoisFatores.
    Route::prefix('dois-fatores')->name('dois-fatores.')->controller(DoisFatoresController::class)->group(function () {
        Route::get('/configurar', 'configurar')->name('configurar');
        Route::post('/configurar', 'ativar')->name('ativar');
        Route::get('/codigos-de-recuperacao', 'codigos')->name('codigos');
        Route::get('/verificar', 'verificar')->name('verificar');
        Route::post('/verificar', 'confirmar')->name('confirmar');
    });

    Route::view('/', 'inicio')->name('inicio');

    Route::get('/conta/senha', [AlterarSenhaController::class, 'edit'])->name('senha.edit');
    Route::put('/conta/senha', [AlterarSenhaController::class, 'update'])->name('senha.update');
});
