<?php

namespace Tests\Feature;

use App\Enums\TipoProcesso;
use App\Models\PalavraSeguranca;
use App\Models\Processo;
use App\Models\User;
use App\Models\UsuarioOab;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAutorizadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_advogado_pode_ter_mais_de_uma_oab(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();
        UsuarioOab::query()->create(['usuario_id' => $advogado->id, 'oab_numero' => '123456', 'oab_uf' => 'RJ', 'principal' => true]);
        UsuarioOab::query()->create(['usuario_id' => $advogado->id, 'oab_numero' => '654321', 'oab_uf' => 'SP']);

        $this->assertSame(2, UsuarioOab::query()->where('usuario_id', $advogado->id)->count());
    }

    public function test_palavra_de_seguranca_nunca_se_repete(): void
    {
        PalavraSeguranca::query()->create(['palavra' => 'jabuticaba', 'categoria' => 'fruta', 'lote' => 1]);

        $this->expectException(QueryException::class);
        PalavraSeguranca::query()->create(['palavra' => 'jabuticaba', 'categoria' => 'fruta', 'lote' => 1]);
    }

    public function test_processo_e_caso_guardam_quem_criou(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();
        $this->actingAs($advogado);

        $processo = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial]);

        $this->assertSame($advogado->id, $processo->fresh()->criado_por);
    }
}
