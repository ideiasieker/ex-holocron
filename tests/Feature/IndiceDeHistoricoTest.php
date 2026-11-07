<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Models\Andamento;
use App\Models\Processo;
use App\Services\IndiceDeHistorico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IndiceDeHistoricoTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconhece_andamento_ja_existente_no_mesmo_dia(): void
    {
        $processo = Processo::factory()->create();
        Andamento::query()->create([
            'processo_id' => $processo->id,
            'data' => Carbon::parse('2024-06-03 10:00:00'),
            'descricao' => 'Distribuição Automatica',
            'fonte' => FontePublicacao::Datajud,
        ]);

        $indice = IndiceDeHistorico::carregar();

        $this->assertTrue($indice->jaExiste($processo->id, Carbon::parse('2024-06-03'), 'Distribuição Automatica'));
        $this->assertTrue($indice->jaExiste($processo->id, Carbon::parse('2024-06-03'), 'DISTRIBUIÇÃO AUTOMATICA'));
        $this->assertFalse($indice->jaExiste($processo->id, Carbon::parse('2024-06-04'), 'Distribuição Automatica'));
        $this->assertFalse($indice->jaExiste($processo->id, Carbon::parse('2024-06-03'), 'Conclusão ao Relator'));
    }

    public function test_reconhece_publicacao_quando_o_texto_comeca_igual(): void
    {
        $processo = Processo::factory()->create();
        Andamento::query()->create([
            'processo_id' => $processo->id,
            'data' => Carbon::parse('2026-01-26 00:00:00'),
            'descricao' => 'Intimação/Citação Eletrônica - DEFENSORIA',
            'fonte' => FontePublicacao::Djen,
        ]);

        $indice = IndiceDeHistorico::carregar();

        $this->assertTrue($indice->jaExiste($processo->id, Carbon::parse('2026-01-26'), 'Intimação/Citação Eletrônica - DEFENSORIA PUBLICA GERAL'));
    }
}
