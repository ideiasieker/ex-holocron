<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ExportacaoCompletaSistemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_baixa_zip_com_banco_codigo_e_configuracao(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $resposta = $this->actingAs($administrador)->get(route('configuracoes.importacao-astrea.sistema.exportar'));
        $resposta->assertOk();

        $arquivo = $resposta->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($arquivo) === true);

        $nomes = collect(range(0, $zip->numFiles - 1))->map(fn (int $i) => $zip->getNameIndex($i));
        $this->assertTrue($nomes->contains('banco/manifesto.json'));
        $this->assertTrue($nomes->contains('LEIA-ME.txt'));
        $this->assertTrue($nomes->contains('codigo/composer.json'));
        $this->assertTrue($nomes->contains(fn ($nome) => str_starts_with($nome, 'codigo/app/')));
        $zip->close();
    }

    public function test_quem_nao_e_administrador_nao_exporta_o_sistema(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.importacao-astrea.sistema.exportar'))->assertForbidden();
    }
}
