<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\Processos;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoVariasPartesTest extends TestCase
{
    use RefreshDatabase;

    public function test_processo_aceita_varios_clientes_e_varios_outros_envolvidos(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $area = Area::factory()->create();
        $clientes = Contato::factory()->count(2)->create();
        $outros = Contato::factory()->count(2)->create();

        $processo = app(Processos::class)->abrir(
            $clientes[0],
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $area->id, 'objeto' => 'Vários envolvidos'],
            [$advogado->id => ['papel' => null]],
            null,
            [$clientes[1]],
            [$outros[0], $outros[1]],
        );

        $qualificacaoCliente = Qualificacao::query()->where('representa_cliente', true)->sole();
        $qualificacaoOutros = Qualificacao::query()->where('nome', 'Outros envolvidos')->sole();

        $this->assertSame(2, $processo->contatos()->wherePivot('qualificacao_id', $qualificacaoCliente->id)->count());
        $this->assertSame(2, $processo->contatos()->wherePivot('qualificacao_id', $qualificacaoOutros->id)->count());
    }

    public function test_processo_aceita_nenhum_outro_envolvido(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $area = Area::factory()->create();
        $cliente = Contato::factory()->create();

        $processo = app(Processos::class)->abrir(
            $cliente,
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $area->id, 'objeto' => 'Sem outros'],
            [$advogado->id => ['papel' => null]],
        );

        $this->assertSame(1, $processo->contatos()->count());
    }

    public function test_cadastro_cria_como_cliente_os_nomes_digitados_que_nao_existem(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $area = Area::factory()->create();
        $existente = Contato::factory()->create(['nome' => 'Maria Existente']);

        $this->actingAs($advogado)->post(route('processos.store'), [
            'tipo' => TipoProcesso::Extrajudicial->value,
            'area_id' => $area->id,
            'objeto' => 'Cadastro por lista',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$advogado->id],
            'papeis' => [$advogado->id => 'Advogado'],
            'clientes' => [$existente->id],
            'clientes_novos' => ['Cliente Novo'],
            'outros_novos' => ['Testemunha Nova'],
        ])->assertRedirect();

        $cliente = Contato::query()->where('nome', 'Cliente Novo')->sole();
        $testemunha = Contato::query()->where('nome', 'Testemunha Nova')->sole();

        $this->assertSame(PerfilContato::Cliente, $cliente->perfil);
        $this->assertSame(PerfilContato::Contato, $testemunha->perfil);

        $processo = Processo::query()->where('objeto', 'Cadastro por lista')->sole();
        $this->assertSame(2, $processo->contatos()->wherePivot('qualificacao_id', Qualificacao::query()->where('representa_cliente', true)->sole()->id)->count());
    }

    public function test_cadastro_sem_nenhum_cliente_e_recusado(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $area = Area::factory()->create();

        $this->actingAs($advogado)->post(route('processos.store'), [
            'tipo' => TipoProcesso::Extrajudicial->value,
            'area_id' => $area->id,
            'objeto' => 'Sem cliente',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$advogado->id],
            'papeis' => [$advogado->id => 'Advogado'],
            'outros_novos' => ['Só testemunha'],
        ])->assertSessionHasErrors('clientes');

        $this->assertSame(0, Processo::query()->where('objeto', 'Sem cliente')->count());
    }
}
