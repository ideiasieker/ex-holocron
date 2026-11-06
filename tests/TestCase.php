<?php

namespace Tests;

use App\Jobs\SincronizarProcessoDataJud;
use App\Models\User;
use App\Services\DoisFatores;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Bus;

abstract class TestCase extends BaseTestCase
{
    /**
     * Conexões preservadas e isoladas por transação entre os testes: a
     * principal (null) e a de auditoria, ambas SQLite em memória (phpunit.xml).
     *
     * @var list<string|null>
     */
    protected $connectionsToTransact = [null, 'auditoria'];

    /**
     * As telas não dependem do build do Vite nos testes.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // A consulta imediata ao DataJud só roda nos testes que pedem: sem isso, cada processo com CNJ chamaria a API.
        Bus::fake([SincronizarProcessoDataJud::class]);
    }

    /**
     * Autentica o usuário com o 2FA já verificado nesta sessão.
     */
    protected function entrarComDoisFatores(?User $usuario = null): User
    {
        $usuario ??= User::factory()->comDoisFatores()->create();

        $this->actingAs($usuario)->withSession([DoisFatores::SESSAO_VERIFICADO => $usuario->id]);

        return $usuario;
    }
}
