<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoTarefa;
use App\Models\BloqueioHonorario;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\BloqueiosHonorario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RegraBloqueioGeralTest extends TestCase
{
    use RefreshDatabase;

    public function test_antes_de_2027_o_bloqueio_segue_o_processo(): void
    {
        Carbon::setTestNow('2026-12-30 09:00:00');

        $processoId = $this->criarTarefaAtrasadaParaUmUsuario();
        app(BloqueiosHonorario::class)->verificarAtrasos();

        $this->assertSame($processoId, BloqueioHonorario::query()->sole()->processo_id);
        Carbon::setTestNow();
    }

    public function test_a_partir_de_2027_o_bloqueio_vale_para_todos_os_honorarios(): void
    {
        Carbon::setTestNow('2027-01-02 09:00:00');

        $this->criarTarefaAtrasadaParaUmUsuario();
        app(BloqueiosHonorario::class)->verificarAtrasos();

        $this->assertNull(BloqueioHonorario::query()->sole()->processo_id);
        Carbon::setTestNow();
    }

    private function criarTarefaAtrasadaParaUmUsuario(): int
    {
        $processo = Processo::factory()->create();
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $tarefa = Tarefa::factory()->create([
            'processo_id' => $processo->id,
            'data' => Carbon::parse('2026-12-01'),
            'situacao' => SituacaoTarefa::Pendente,
        ]);
        $tarefa->responsaveis()->sync([$usuario->id]);

        return $processo->id;
    }
}
