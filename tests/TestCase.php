<?php

namespace Tests;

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
}
