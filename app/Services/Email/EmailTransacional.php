<?php

namespace App\Services\Email;

use App\Models\ConfiguracaoEmail;

/**
 * E-mail transacional do escritório (cópias das notificações). Usa a configuração guardada no banco,
 * preenchida pelo administrador. Sem configuração ativa, nada é enviado.
 */
class EmailTransacional
{
    public const MAILER = 'transacional';

    public function configurado(): bool
    {
        $config = ConfiguracaoEmail::atual();

        return $config !== null && $config->ativo && filled($config->servidor) && filled($config->remetente_endereco);
    }

    /**
     * Registra o mailer "transacional" com os valores do banco e devolve o nome do mailer.
     */
    public function preparar(): string
    {
        $config = ConfiguracaoEmail::atual();

        config(['mail.mailers.'.self::MAILER => [
            'transport' => 'smtp',
            'host' => $config->servidor,
            'port' => $config->porta ?: 587,
            'encryption' => $config->criptografia === 'none' ? null : $config->criptografia,
            'username' => $config->usuario,
            'password' => $config->senha,
            'timeout' => 20,
        ]]);

        return self::MAILER;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function remetente(): array
    {
        $config = ConfiguracaoEmail::atual();

        return [(string) $config?->remetente_endereco, (string) ($config?->remetente_nome ?: 'Holocron')];
    }
}
