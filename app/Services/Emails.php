<?php

namespace App\Services;

use App\Models\EmailSincronizado;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Regras do e-mail (D26 a D28; núcleo D-32):
 *
 * - Sugestão de processo pelo número CNJ achado no assunto ou no corpo. A
 *   sugestão fica guardada à parte e nunca é aplicada sozinha (D27).
 * - O vínculo com o processo é feito por quem vê o e-mail, confirmando.
 */
class Emails
{
    /**
     * Expressão do número CNJ, com ou sem máscara.
     */
    private const PADRAO_CNJ = '/\b\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}\b/';

    /**
     * Procura um número CNJ de processo cadastrado e guarda como sugestão.
     */
    public function sugerirProcesso(EmailSincronizado $email): ?Processo
    {
        preg_match_all(self::PADRAO_CNJ, $email->assunto.' '.$email->corpo_texto, $encontrados);

        foreach ($encontrados[0] as $numero) {
            $processo = Processo::query()->where('numero_cnj', preg_replace('/\D/', '', $numero))->first();

            if ($processo !== null) {
                $email->update(['processo_sugerido_id' => $processo->id]);

                return $processo;
            }
        }

        return null;
    }

    /**
     * Vínculo confirmado por quem pode ver o e-mail (D27).
     *
     * @throws AuthorizationException
     */
    public function vincularProcesso(EmailSincronizado $email, Processo $processo, User $usuario): EmailSincronizado
    {
        if (Gate::forUser($usuario)->denies('ver-registro', $email)) {
            throw new AuthorizationException('Você não tem acesso a este e-mail.');
        }

        $email->update(['processo_id' => $processo->id, 'processo_sugerido_id' => null]);

        return $email;
    }
}
