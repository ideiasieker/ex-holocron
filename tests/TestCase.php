<?php

namespace Tests;

use App\Models\User;
use App\Services\DoisFatores;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
