<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\AreasHolocron;
use App\Services\BancoHolocron;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class AreasHolocronTest extends TestCase
{
    use RefreshDatabase;

    public function test_toda_tabela_de_dados_pertence_a_exatamente_uma_area(): void
    {
        $tabelas = collect(AreasHolocron::AREAS)->flatMap(fn (array $area): array => $area[1])->all();

        $this->assertSame(count($tabelas), count(array_unique($tabelas)), 'Uma tabela aparece em duas áreas.');
        $this->assertEqualsCanonicalizing(
            app(BancoHolocron::class)->tabelasLimpaveis(),
            $tabelas,
            'Tabela de dados sem área: inclua em AreasHolocron::AREAS (ou em BancoHolocron::CONFIGURACOES).',
        );
    }

    public function test_exportacao_da_area_traz_so_as_tabelas_dela(): void
    {
        Contato::factory()->create();
        Lancamento::factory()->create();

        $caminho = app(BancoHolocron::class)->exportar('contatos');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($caminho) === true);

        $this->assertNotFalse($zip->locateName('contatos.jsonl'));
        $this->assertFalse($zip->locateName('lancamentos.jsonl'));
        $this->assertSame('contatos', json_decode($zip->getFromName('manifesto.json'), true)['area']);

        $zip->close();
        @unlink($caminho);
    }

    public function test_limpar_area_nao_toca_em_outra_area(): void
    {
        Contato::factory()->create();
        Lancamento::factory()->create();

        app(AreasHolocron::class)->limpar('financeiro');

        $this->assertSame(0, Lancamento::query()->count());
        $this->assertSame(1, Contato::query()->count());
    }

    public function test_limpar_processos_desliga_tarefa_que_apontava_para_ele(): void
    {
        $processo = Processo::factory()->create();
        $tarefa = Tarefa::factory()->create(['processo_id' => $processo->id]);

        app(AreasHolocron::class)->limpar('processos');

        $this->assertSame(0, Processo::query()->count());
        $this->assertNull($tarefa->fresh()->processo_id);
    }

    public function test_ida_e_volta_de_uma_area(): void
    {
        $lancamento = Lancamento::factory()->create();
        $caminho = app(BancoHolocron::class)->exportar('financeiro');

        app(AreasHolocron::class)->limpar('financeiro');
        $this->assertSame(0, Lancamento::query()->count());

        $total = app(AreasHolocron::class)->importar('financeiro', $caminho);

        // A área também traz as formas de pagamento padrão (formas_pagamento), por isso o total não é só o lançamento.
        $this->assertGreaterThanOrEqual(1, $total);
        $this->assertSame($lancamento->id, Lancamento::query()->sole()->id);
        @unlink($caminho);
    }

    public function test_importacao_recusa_area_com_registros(): void
    {
        Contato::factory()->create();
        $caminho = app(BancoHolocron::class)->exportar('contatos');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ainda tem registros');

        try {
            app(AreasHolocron::class)->importar('contatos', $caminho);
        } finally {
            @unlink($caminho);
        }
    }

    public function test_importacao_recusa_arquivo_de_outra_area(): void
    {
        Contato::factory()->create();
        $caminho = app(BancoHolocron::class)->exportar('contatos');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não é da área');

        try {
            app(AreasHolocron::class)->importar('financeiro', $caminho);
        } finally {
            @unlink($caminho);
        }
    }

    public function test_contatos_nao_limpa_enquanto_outras_areas_dependem_deles(): void
    {
        Contato::factory()->create();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('processo_contato.contato_id');

        app(AreasHolocron::class)->limpar('contatos');
    }

    public function test_limpar_area_mantem_os_estados_de_prazo_do_sistema(): void
    {
        Processo::factory()->create();

        app(AreasHolocron::class)->limpar('processos');

        $this->assertSame(5, DB::table('estados_prazo')->whereNotNull('codigo')->count());
    }

    public function test_so_administrador_limpa_uma_area(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();

        $this->actingAs($advogado)->post(route('configuracoes.importacao-astrea.areas.limpar', 'financeiro'), [
            'confirmacao' => 'LIMPAR', 'backup' => '1',
        ])->assertForbidden();
    }

    public function test_limpeza_de_area_exige_confirmacao(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Lancamento::factory()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.areas.limpar', 'financeiro'), [
            'confirmacao' => 'limpar', 'backup' => '1',
        ])->assertSessionHasErrors('confirmacao');

        $this->assertSame(1, DB::table('lancamentos')->count());
    }
}
