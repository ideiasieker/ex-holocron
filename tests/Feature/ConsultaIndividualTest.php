<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Models\User;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ConsultaIndividualTest extends TestCase
{
    use RefreshDatabase;

    private function cnjTjrj(string $sequencial): string
    {
        $resto = '20238190068';

        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    private function entrar(): User
    {
        $this->entrarComDoisFatores();

        return auth()->user();
    }

    public function test_consulta_individual_cria_registro_do_tribunal_escolhido_e_enfileira(): void
    {
        Bus::fake();
        $this->entrar();

        $this->post(route('processos.consulta.individual.store'), [
            'tribunal' => 'TJRJ',
            'numero' => $this->cnjTjrj('0805514'),
        ])->assertRedirect();

        $registro = ConsultaProcessualRegistro::query()->sole();
        $this->assertSame('TJRJ', $registro->parametros['tribunal']);
        $this->assertSame('individual', $registro->parametros['modo']);
        $this->assertCount(1, $registro->itens);
        Bus::assertDispatched(ConsultarLoteCnj::class, fn (ConsultarLoteCnj $job): bool => $job->registroId === $registro->id);
    }

    public function test_recusa_cnj_de_outro_tribunal(): void
    {
        Bus::fake();
        $this->entrar();

        $this->post(route('processos.consulta.individual.store'), [
            'tribunal' => 'TJSP',
            'numero' => $this->cnjTjrj('0805514'),
        ])->assertSessionHasErrors('numero');

        $this->assertSame(0, ConsultaProcessualRegistro::query()->count());
        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }

    public function test_recusa_numero_invalido(): void
    {
        Bus::fake();
        $this->entrar();

        $this->post(route('processos.consulta.individual.store'), [
            'tribunal' => 'TJRJ',
            'numero' => '123',
        ])->assertSessionHasErrors('numero');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }
}
