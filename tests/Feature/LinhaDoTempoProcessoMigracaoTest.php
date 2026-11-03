<?php

namespace Tests\Feature;

use App\Enums\EventoCaso;
use App\Models\Caso;
use App\Models\Processo;
use App\Models\ProcessoLinhaTempo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LinhaDoTempoProcessoMigracaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_historico_do_caso_vai_para_o_processo_ligado(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();
        $processo = Processo::factory()->create();
        $caso = Caso::factory()->create(['processo_id' => $processo->id]);
        $semProcesso = Caso::factory()->create(['processo_id' => null]);

        DB::table('caso_linha_tempo')->insert([
            ['caso_id' => $caso->id, 'tipo' => EventoCaso::Aberto->value, 'descricao' => 'Caso aberto.', 'dados' => null, 'usuario_id' => $usuario->id, 'ocorrido_em' => now()->subDays(2), 'created_at' => now(), 'updated_at' => now()],
            ['caso_id' => $caso->id, 'tipo' => EventoCaso::Historico->value, 'descricao' => 'Anotação.', 'dados' => '{"a":1}', 'usuario_id' => $usuario->id, 'ocorrido_em' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()],
            ['caso_id' => $semProcesso->id, 'tipo' => EventoCaso::Aberto->value, 'descricao' => 'Sem processo.', 'dados' => null, 'usuario_id' => $usuario->id, 'ocorrido_em' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        // A tabela já foi criada pelas migrações de teste: recria para rodar a migração de dados.
        Schema::dropIfExists('processo_linha_tempo');
        $migracao = require database_path('migrations/2026_11_03_100000_cria_linha_do_tempo_de_processos.php');
        $migracao->up();

        $linhas = ProcessoLinhaTempo::query()->where('processo_id', $processo->id)->get();

        $this->assertCount(2, $linhas);
        $this->assertSame(0, ProcessoLinhaTempo::query()->where('descricao', 'Sem processo.')->count());
        $this->assertSame(['Anotação.', 'Caso aberto.'], $processo->linhaDoTempo()->get()->sortBy('descricao')->pluck('descricao')->values()->all());
        $this->assertSame(1, $processo->linhaDoTempo()->where('descricao', 'Anotação.')->first()->dados['a']);
    }
}
