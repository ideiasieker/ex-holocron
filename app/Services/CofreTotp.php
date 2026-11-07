<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Models\CofreTotpConta;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Authenticator (D63): cadastro de contas TOTP, compartilhamento e geração de códigos.
 * Cadastro e compartilhamento são só do administrador (confere o controller pela gate
 * administrar-cofre-totp). Cada geração de código fica na auditoria, sem o código.
 */
class CofreTotp
{
    public function __construct(private Auditoria $auditoria) {}

    /**
     * Contas que o usuário pode ver, em ordem alfabética.
     *
     * @return Collection<int, CofreTotpConta>
     */
    public function visiveisPara(User $usuario): Collection
    {
        return CofreTotpConta::query()->visivelPara($usuario)->with('criador:id,name')->orderBy('titulo')->get();
    }

    /**
     * Cadastra a conta a partir de uma URI otpauth:// ou dos campos preenchidos à mão.
     *
     * @param  array{titulo: string, uri?: ?string, emissor?: ?string, conta?: ?string, segredo?: ?string, digitos?: ?int, periodo?: ?int, algoritmo?: ?string}  $dados
     *
     * @throws ValidationException
     */
    public function cadastrar(array $dados, User $administrador): CofreTotpConta
    {
        return CofreTotpConta::create([
            ...$this->atributosDaConta($dados),
            'criado_por' => $administrador->id,
        ]);
    }

    /**
     * Edita a conta. Sem novo segredo informado, o segredo salvo é mantido.
     */
    public function atualizar(CofreTotpConta $conta, array $dados): CofreTotpConta
    {
        if (blank($dados['uri'] ?? null) && blank($dados['segredo'] ?? null)) {
            $dados['segredo'] = $conta->segredo;
        }

        $conta->update($this->atributosDaConta($dados));

        return $conta;
    }

    /**
     * @return array<string, mixed>
     */
    private function atributosDaConta(array $dados): array
    {
        $informado = filled($dados['uri'] ?? null)
            ? $this->lerUri((string) $dados['uri'])
            : [
                'emissor' => (string) ($dados['emissor'] ?? ''),
                'conta' => (string) ($dados['conta'] ?? ''),
                'segredo' => (string) ($dados['segredo'] ?? ''),
                'digitos' => (int) ($dados['digitos'] ?? 6),
                'periodo' => (int) ($dados['periodo'] ?? 30),
                'algoritmo' => strtolower((string) ($dados['algoritmo'] ?? 'sha1')),
            ];

        $this->validarParametros($informado);

        return [
            'titulo' => $dados['titulo'],
            'emissor' => $informado['emissor'] ?: null,
            'conta' => $informado['conta'] ?: null,
            'segredo' => $informado['segredo'],
            'digitos' => $informado['digitos'],
            'periodo' => $informado['periodo'],
            'algoritmo' => $informado['algoritmo'],
        ];
    }

    /**
     * Gera o código atual. Cada chamada fica registrada na auditoria, sem o código.
     *
     * @return array{codigo: string, segundos_restantes: int, titulo: string}
     */
    public function gerarCodigo(CofreTotpConta $conta): array
    {
        $agora = time();
        $codigo = Totp::codigo($conta->segredo, $agora, $conta->periodo, $conta->digitos, $conta->algoritmo);

        $this->auditoria->registrarModelo(AcaoAuditoria::GerarCodigoTotp, $conta, dadosDepois: ['gerado_em' => now()->toDateTimeString()]);

        return [
            'codigo' => $this->formatar($codigo),
            'segundos_restantes' => Totp::segundosRestantes($agora, $conta->periodo),
            'titulo' => $conta->titulo,
        ];
    }

    public function compartilhar(CofreTotpConta $conta, User $destinatario, User $administrador): void
    {
        if ($conta->usuarios()->whereKey($destinatario->id)->exists()) {
            return;
        }

        $conta->usuarios()->attach($destinatario->id, ['concedido_por' => $administrador->id]);

        $this->auditoria->registrar(
            acao: AcaoAuditoria::CompartilharTotp,
            entidade: $conta->getTable(),
            entidadeId: $conta->getKey(),
            entidadeCodigoPublico: $conta->codigo_publico,
            dadosDepois: ['usuario_id' => $destinatario->id],
        );
    }

    public function removerCompartilhamento(CofreTotpConta $conta, User $destinatario): void
    {
        if ($conta->usuarios()->detach($destinatario->id) === 0) {
            return;
        }

        $this->auditoria->registrar(
            acao: AcaoAuditoria::RemoverCompartilhamentoTotp,
            entidade: $conta->getTable(),
            entidadeId: $conta->getKey(),
            entidadeCodigoPublico: $conta->codigo_publico,
            dadosDepois: ['usuario_id' => $destinatario->id],
        );
    }

    /**
     * @return array{emissor: string, conta: string, segredo: string, digitos: int, periodo: int, algoritmo: string}
     *
     * @throws ValidationException
     */
    private function lerUri(string $uri): array
    {
        try {
            return Totp::lerUri($uri);
        } catch (\InvalidArgumentException $erro) {
            throw ValidationException::withMessages(['uri' => $erro->getMessage()]);
        }
    }

    /**
     * @param  array{segredo: string, digitos: int, periodo: int, algoritmo: string}  $parametros
     *
     * @throws ValidationException
     */
    private function validarParametros(array $parametros): void
    {
        try {
            Totp::base32Decodificar($parametros['segredo']);
        } catch (\InvalidArgumentException $erro) {
            throw ValidationException::withMessages(['segredo' => 'Segredo inválido: use a chave em base32 (letras A-Z e números 2-7).']);
        }

        if (! in_array($parametros['digitos'], [6, 8], true)) {
            throw ValidationException::withMessages(['digitos' => 'O código deve ter 6 ou 8 dígitos.']);
        }

        if ($parametros['periodo'] < 15 || $parametros['periodo'] > 120) {
            throw ValidationException::withMessages(['periodo' => 'O período deve estar entre 15 e 120 segundos.']);
        }

        if (! in_array($parametros['algoritmo'], Totp::ALGORITMOS, true)) {
            throw ValidationException::withMessages(['algoritmo' => 'Algoritmo não suportado.']);
        }
    }

    private function formatar(string $codigo): string
    {
        $metade = intdiv(strlen($codigo), 2);

        return substr($codigo, 0, $metade).' '.substr($codigo, $metade);
    }
}
