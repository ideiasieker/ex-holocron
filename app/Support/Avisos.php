<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Support\Facades\Notification;

/**
 * Atalhos para enviar avisos internos.
 */
class Avisos
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public static function paraAdministradores(string $tipo, string $titulo, string $mensagem, array $dados = []): void
    {
        if (Importacao::emCurso()) {
            return;
        }

        Notification::send(
            User::query()->where('ativo', true)->where('perfil', Perfil::Administrador)->get(),
            new Aviso($tipo, $titulo, $mensagem, $dados),
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function paraUsuario(User $usuario, string $tipo, string $titulo, string $mensagem, array $dados = []): void
    {
        $usuario->notify(new Aviso($tipo, $titulo, $mensagem, $dados));
    }

    public static function dinheiro(float|string $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }
}
