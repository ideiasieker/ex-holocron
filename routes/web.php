<?php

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
    Route::post('/redefinir-senha', [RedefinirSenhaController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'inicio')->name('inicio');
    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');
});
