<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\DoisFatores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ações do administrador sobre o 2FA de outro usuário (D33): zerar (celular
 * perdido), dispensar e voltar a exigir. Cada ação pede motivo e vai para a
 * auditoria. O administrador não altera o próprio 2FA por aqui.
 */
class UsuarioDoisFatoresController extends Controller
{
    public function __construct(
        private DoisFatores $doisFatores,
        private Auditoria $auditoria,
    ) {}

    public function zerar(Request $request, User $usuario): RedirectResponse
    {
        $motivo = $this->validarMotivo($request, $usuario);

        $this->doisFatores->zerar($usuario);
        $this->registrar($usuario, 'zerado', $motivo);

        return $this->voltar("2FA de {$usuario->name} zerado. No próximo acesso, ele cadastra o autenticador de novo.");
    }

    public function dispensar(Request $request, User $usuario): RedirectResponse
    {
        $motivo = $this->validarMotivo($request, $usuario);

        $usuario->forceFill(['dois_fatores_dispensado' => true])->save();
        $this->registrar($usuario, 'dispensado', $motivo);

        return $this->voltar("{$usuario->name} não precisa mais do 2FA para entrar.");
    }

    public function exigir(Request $request, User $usuario): RedirectResponse
    {
        $this->impedirOProprioAdministrador($request, $usuario);

        $usuario->forceFill(['dois_fatores_dispensado' => false])->save();
        $this->doisFatores->encerrarSessoes($usuario);
        $this->registrar($usuario, 'exigido', null);

        return $this->voltar("{$usuario->name} volta a precisar do 2FA para entrar.");
    }

    private function validarMotivo(Request $request, User $usuario): string
    {
        $this->impedirOProprioAdministrador($request, $usuario);

        return $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo.'],
        )['motivo'];
    }

    private function impedirOProprioAdministrador(Request $request, User $usuario): void
    {
        abort_if($request->user()->is($usuario), 403, 'Peça a outro administrador para alterar o seu 2FA.');
    }

    private function registrar(User $usuario, string $situacao, ?string $motivo): void
    {
        $this->auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: 'users',
            entidadeId: $usuario->id,
            entidadeCodigoPublico: $usuario->codigo_publico,
            dadosDepois: array_filter(['dois_fatores' => $situacao, 'motivo' => $motivo]),
        );
    }

    private function voltar(string $mensagem): RedirectResponse
    {
        return redirect()->route('usuarios.index')->with('status', $mensagem);
    }
}
