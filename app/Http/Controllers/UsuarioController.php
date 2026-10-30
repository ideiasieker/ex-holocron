<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

/**
 * Lista de usuários do administrador. Por enquanto só com a situação do 2FA;
 * o cadastro completo entra na Fase 3.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::query()->orderBy('name')->paginate(50),
        ]);
    }
}
