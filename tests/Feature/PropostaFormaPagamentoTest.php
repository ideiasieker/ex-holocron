<?php

namespace Tests\Feature;

use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\FormaPagamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropostaFormaPagamentoTest extends TestCase
{
    use RefreshDatabase;

    private function forma(string $nome, string $tipo): FormaPagamento
    {
        return FormaPagamento::query()->create(['nome' => $nome, 'tipo' => $tipo, 'ativo' => true]);
    }

    public function test_forma_com_exito_exige_o_percentual(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atendimento = Atendimento::query()->create(['descricao' => 'Teste', 'modalidade' => 'presencial']);
        $exito = $this->forma('Inicial + % de êxito', 'inicial_exito');

        $this->actingAs($admin)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '1.000', 'forma_pagamento_id' => $exito->id,
        ])->assertSessionHasErrors('percentual_exito', null, 'proposta');

        $this->assertSame(0, AtendimentoProposta::query()->count());
    }

    public function test_salva_forma_e_percentual_e_descarta_percentual_de_forma_sem_exito(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atendimento = Atendimento::query()->create(['descricao' => 'Teste', 'modalidade' => 'presencial']);
        $exito = $this->forma('Inicial + % de êxito', 'inicial_exito');
        $avista = $this->forma('Pagamento à vista', 'avista');

        $this->actingAs($admin)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '1.000', 'forma_pagamento_id' => $exito->id, 'percentual_exito' => '20',
        ])->assertSessionHasNoErrors();

        $proposta = AtendimentoProposta::query()->firstOrFail();
        $this->assertSame($exito->id, $proposta->forma_pagamento_id);
        $this->assertSame('20.00', $proposta->percentual_exito);

        $this->actingAs($admin)->post(route('atendimentos.propostas.store', $atendimento), [
            'tipo_honorario' => 'inicial', 'valor' => '1.000', 'forma_pagamento_id' => $avista->id, 'percentual_exito' => '20',
        ])->assertSessionHasNoErrors();

        $proposta->refresh();
        $this->assertSame($avista->id, $proposta->forma_pagamento_id);
        $this->assertNull($proposta->percentual_exito);
        $this->assertSame(1, AtendimentoProposta::query()->count());
    }

    public function test_ficha_mostra_o_nome_da_forma_escolhida(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atendimento = Atendimento::query()->create(['descricao' => 'Teste', 'modalidade' => 'presencial']);
        $avista = $this->forma('Pagamento à vista', 'avista');
        $atendimento->propostas()->create(['versao' => 1, 'tipo_honorario' => 'inicial', 'valor' => 800, 'forma_pagamento_id' => $avista->id, 'autor_id' => $admin->id]);

        $this->actingAs($admin)->get(route('atendimentos.show', $atendimento).'?aba=proposta')
            ->assertOk()->assertSee('Pagamento à vista');
    }
}
