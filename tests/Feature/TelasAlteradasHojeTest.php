<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelasAlteradasHojeTest extends TestCase
{
    use RefreshDatabase;

    public function test_telas_alteradas_respondem_sem_erro(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador, 'name' => 'Admin Teste']);
        $outra = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Outra Teste']);

        $this->actingAs($admin)->post(route('mensagens.store'), ['destinatarios' => [$outra->id], 'assunto' => 'Teste', 'corpo' => 'Oi']);

        foreach ([
            'inicio' => null,
            'agenda.index' => null,
            'tarefas.index' => null,
            'contatos.index' => null,
            'atendimentos.index' => null,
            'mensagens.index' => null,
            'mensagens.email.novo' => null,
            'financeiro.lancamentos' => null,
            'financeiro.livro-caixa' => null,
            'financeiro.honorarios' => null,
            'financeiro.meus-pagamentos' => null,
            'configuracoes.financeiro.index' => null,
            'configuracoes.listas.index' => ['lista' => 'areas'],
        ] as $rota => $parametros) {
            $this->actingAs($admin)->get(route($rota, $parametros ?? []))->assertOk();
        }

        $this->actingAs($admin)->get(route('mensagens.pessoa', $outra))->assertOk()->assertSee('Teste');
    }
}
