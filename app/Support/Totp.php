<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Códigos TOTP (RFC 6238, sobre o HOTP da RFC 4226), sem dependências externas.
 */
class Totp
{
    private const ALFABETO_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** @var list<string> */
    public const ALGORITMOS = ['sha1', 'sha256', 'sha512'];

    public static function base32Decodificar(string $segredo): string
    {
        $limpo = strtoupper((string) preg_replace('/[\s=-]/', '', $segredo));
        $valor = 0;
        $bits = 0;
        $saida = '';

        foreach (str_split($limpo) as $caractere) {
            $indice = strpos(self::ALFABETO_BASE32, $caractere);

            if ($indice === false) {
                throw new InvalidArgumentException('Segredo base32 inválido.');
            }

            $valor = (($valor << 5) | $indice) & 0xFFFF;
            $bits += 5;

            if ($bits >= 8) {
                $bits -= 8;
                $saida .= chr(($valor >> $bits) & 0xFF);
            }
        }

        if ($saida === '') {
            throw new InvalidArgumentException('Segredo base32 vazio.');
        }

        return $saida;
    }

    public static function hotp(string $chave, int $contador, int $digitos = 6, string $algoritmo = 'sha1'): string
    {
        $hash = hash_hmac($algoritmo, pack('J', $contador), $chave, true);
        $deslocamento = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binario = ((ord($hash[$deslocamento]) & 0x7F) << 24)
            | (ord($hash[$deslocamento + 1]) << 16)
            | (ord($hash[$deslocamento + 2]) << 8)
            | ord($hash[$deslocamento + 3]);

        return str_pad((string) ($binario % (10 ** $digitos)), $digitos, '0', STR_PAD_LEFT);
    }

    /**
     * Código válido no instante informado (segundos Unix).
     */
    public static function codigo(string $segredoBase32, int $momento, int $periodo = 30, int $digitos = 6, string $algoritmo = 'sha1'): string
    {
        return self::hotp(self::base32Decodificar($segredoBase32), intdiv($momento, $periodo), $digitos, $algoritmo);
    }

    public static function segundosRestantes(int $momento, int $periodo = 30): int
    {
        return $periodo - ($momento % $periodo);
    }

    /**
     * Lê uma URI otpauth://totp/Emissor:conta?secret=...&issuer=... (formato do Google Authenticator).
     *
     * @return array{emissor: string, conta: string, segredo: string, digitos: int, periodo: int, algoritmo: string}
     */
    public static function lerUri(string $uri): array
    {
        $partes = parse_url(trim($uri));

        if (($partes['scheme'] ?? null) !== 'otpauth' || ($partes['host'] ?? null) !== 'totp') {
            throw new InvalidArgumentException('Informe uma URI otpauth://totp/.');
        }

        parse_str($partes['query'] ?? '', $query);
        $rotulo = rawurldecode(ltrim($partes['path'] ?? '', '/'));
        [$emissorRotulo, $resto] = array_pad(explode(':', $rotulo, 2), 2, null);
        $conta = $resto ?? $emissorRotulo;

        return [
            'emissor' => (string) ($query['issuer'] ?? ($resto !== null ? $emissorRotulo : '')),
            'conta' => (string) $conta,
            'segredo' => (string) ($query['secret'] ?? ''),
            'digitos' => (int) ($query['digits'] ?? 6),
            'periodo' => (int) ($query['period'] ?? 30),
            'algoritmo' => strtolower((string) ($query['algorithm'] ?? 'SHA1')),
        ];
    }
}
