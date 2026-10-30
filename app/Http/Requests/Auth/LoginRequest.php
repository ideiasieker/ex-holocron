<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Tentativas permitidas por e-mail e IP antes do bloqueio temporário.
     */
    public const MAXIMO_TENTATIVAS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Autentica só usuários ativos. Senha errada, usuário inexistente ou
     * inativo geram o evento Failed, registrado na auditoria (D14).
     *
     * @throws ValidationException
     */
    public function autenticar(): void
    {
        $this->garantirQueNaoEstaBloqueado();

        $autenticado = Auth::attemptWhen(
            $this->only('email', 'password'),
            fn (User $usuario): bool => $usuario->ativo,
        );

        if (! $autenticado) {
            RateLimiter::hit($this->chaveLimite());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->chaveLimite());
    }

    /**
     * @throws ValidationException
     */
    private function garantirQueNaoEstaBloqueado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->chaveLimite(), self::MAXIMO_TENTATIVAS)) {
            return;
        }

        event(new Lockout($this));

        $segundos = RateLimiter::availableIn($this->chaveLimite());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $segundos,
                'minutes' => ceil($segundos / 60),
            ]),
        ]);
    }

    private function chaveLimite(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
