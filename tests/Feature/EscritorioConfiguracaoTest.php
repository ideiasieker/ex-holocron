<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\EscritorioDados;
use App\Models\User;
use App\Support\TagsDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EscritorioConfiguracaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_salva_os_dados_do_escritorio_e_viram_campos(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.escritorio.salvar'), [
            'nome' => 'Djuric Advocacia', 'endereco' => 'Rua Teste, 10', 'oab' => 'OAB/SP 000.000',
            'advogado_responsavel' => 'Dr. Teste', 'pix' => 'financeiro@djuricadvocacia.test',
        ])->assertRedirect();

        $this->assertSame('Djuric Advocacia', EscritorioDados::atual()->nome);
        $contrato = Contrato::query()->create(['contato_id' => Contato::factory()->create()->id, 'tipo' => 'contrato', 'situacao' => 'pendente']);
        $valores = TagsDocumento::valores($contrato);

        $this->assertSame('Djuric Advocacia', $valores['escritorio.nome']);
        $this->assertSame('Dr. Teste', $valores['escritorio.advogado_responsavel']);
        $this->assertArrayHasKey('escritorio.pix', TagsDocumento::catalogo());
    }

    public function test_usuario_comum_nao_acessa_os_dados_do_escritorio(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('configuracoes.escritorio.index'))->assertForbidden();
    }
}
