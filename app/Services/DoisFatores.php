<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Verificação em duas etapas obrigatória (TOTP, Google Authenticator).
 *
 * - O segredo fica criptografado em users.dois_fatores_segredo.
 * - Os códigos de recuperação ficam só como hash bcrypt e valem uma vez.
 * - Um código TOTP já aceito não vale de novo (dois_fatores_ultimo_passo).
 * - "Confiar neste navegador" grava um cookie assinado que expira no prazo
 *   configurado e perde a validade se o 2FA do usuário for refeito.
 */
class DoisFatores
{
    public const COOKIE_NAVEGADOR = 'holocron_navegador_confiavel';

    public const SESSAO_VERIFICADO = 'dois_fatores.verificado';

    /**
     * Códigos de recuperação em texto, mostrados uma única vez.
     */
    public const SESSAO_CODIGOS = 'dois_fatores.codigos_recuperacao';

    public function __construct(private Google2FA $google2fa) {}

    public function gerarSegredo(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * QR Code em SVG para cadastrar o segredo no aplicativo autenticador.
     */
    public function qrCodeSvg(User $usuario, string $segredo): string
    {
        $url = $this->google2fa->getQRCodeUrl(
            (string) config('auth.dois_fatores.emissor'),
            $usuario->email,
            $segredo,
        );

        $renderizador = new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd);

        return (new Writer($renderizador))->writeString($url);
    }

    /**
     * Confere o código do cadastro. Se valer, ativa o 2FA e devolve os
     * códigos de recuperação em texto, para mostrar uma única vez. A
     * auditoria do model registra a ativação (dois_fatores_confirmado_em).
     *
     * @return list<string>|null
     */
    public function ativar(User $usuario, string $segredo, string $codigo): ?array
    {
        $passo = $this->google2fa->verifyKeyNewer($segredo, $this->limparCodigo($codigo), 0);

        if ($passo === false) {
            return null;
        }

        $usuario->forceFill([
            'dois_fatores_segredo' => $segredo,
            'dois_fatores_confirmado_em' => now(),
            'dois_fatores_ultimo_passo' => $passo,
        ]);

        return $this->trocarCodigosRecuperacao($usuario);
    }

    /**
     * Aceita o código do autenticador ou um código de recuperação ainda não usado.
     */
    public function verificar(User $usuario, ?string $codigo): bool
    {
        $codigo = trim((string) $codigo);

        if ($codigo === '' || ! $usuario->temDoisFatoresAtivo()) {
            return false;
        }

        return $this->verificarCodigoAutenticador($usuario, $codigo)
            || $this->usarCodigoRecuperacao($usuario, $codigo);
    }

    /**
     * Gera novos códigos de recuperação, salva só o hash e devolve o texto.
     *
     * @return list<string>
     */
    public function trocarCodigosRecuperacao(User $usuario): array
    {
        $codigos = collect(range(1, (int) config('auth.dois_fatores.codigos_recuperacao')))
            ->map(fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();

        $usuario->forceFill([
            'dois_fatores_codigos_recuperacao' => array_map(fn (string $codigo): string => Hash::make($codigo), $codigos),
        ])->save();

        return $codigos;
    }

    /**
     * Zera o 2FA (celular perdido): apaga segredo e códigos e encerra as
     * sessões abertas. No próximo acesso o usuário cadastra o autenticador
     * de novo. Cookies de navegador confiável deixam de valer.
     */
    public function zerar(User $usuario): void
    {
        $usuario->forceFill([
            'dois_fatores_segredo' => null,
            'dois_fatores_codigos_recuperacao' => null,
            'dois_fatores_confirmado_em' => null,
            'dois_fatores_ultimo_passo' => null,
        ])->save();

        $this->encerrarSessoes($usuario);
    }

    /**
     * Encerra as sessões abertas do usuário (sessões no banco).
     */
    public function encerrarSessoes(User $usuario): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->delete();
        }
    }

    public function navegadorConfiavel(Request $request, User $usuario): bool
    {
        $dados = json_decode((string) $request->cookie(self::COOKIE_NAVEGADOR), true);

        if (! is_array($dados) || ! isset($dados['u'], $dados['e'], $dados['h'])) {
            return false;
        }

        return (int) $dados['u'] === $usuario->id
            && (int) $dados['e'] > now()->timestamp
            && hash_equals($this->assinatura($usuario, (int) $dados['e']), (string) $dados['h']);
    }

    public function cookieNavegadorConfiavel(User $usuario): Cookie
    {
        $dias = (int) config('auth.dois_fatores.confiar_navegador_dias');
        $expira = now()->addDays($dias)->timestamp;

        return cookie(
            self::COOKIE_NAVEGADOR,
            json_encode(['u' => $usuario->id, 'e' => $expira, 'h' => $this->assinatura($usuario, $expira)]),
            $dias * 24 * 60,
        );
    }

    private function verificarCodigoAutenticador(User $usuario, string $codigo): bool
    {
        $codigo = $this->limparCodigo($codigo);

        if (! preg_match('/^\d{6}$/', $codigo)) {
            return false;
        }

        $passo = $this->google2fa->verifyKeyNewer(
            $usuario->dois_fatores_segredo,
            $codigo,
            (int) $usuario->dois_fatores_ultimo_passo,
        );

        if ($passo === false) {
            return false;
        }

        $usuario->forceFill(['dois_fatores_ultimo_passo' => $passo])->save();

        return true;
    }

    private function usarCodigoRecuperacao(User $usuario, string $codigo): bool
    {
        $codigo = Str::lower($codigo);
        $hashes = $usuario->dois_fatores_codigos_recuperacao ?? [];

        foreach ($hashes as $indice => $hash) {
            if (Hash::check($codigo, $hash)) {
                unset($hashes[$indice]);

                $usuario->forceFill(['dois_fatores_codigos_recuperacao' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }

    private function limparCodigo(string $codigo): string
    {
        return preg_replace('/\s+/', '', $codigo);
    }

    /**
     * Muda quando o 2FA é refeito: cookies antigos deixam de valer.
     */
    private function assinatura(User $usuario, int $expira): string
    {
        return hash_hmac(
            'sha256',
            $usuario->id.'|'.$expira.'|'.$usuario->dois_fatores_confirmado_em?->timestamp,
            (string) config('app.key'),
        );
    }
}
