<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Services\UniaoDeContatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UniaoDeContatosTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_cadastros_do_mesmo_nome_no_principal_e_move_as_referencias(): void
    {
        $qualificacao = Qualificacao::factory()->create(['representa_cliente' => true]);
        $comProcessos = Contato::factory()->create(['nome' => 'Fabio Alexandre Simões Leite']);
        $duplicado = Contato::factory()->create(['nome' => 'Fabio Alexandre Simoes Leite', 'codigo_pasta' => 'N079']);

        $processoA = Processo::factory()->create();
        $processoB = Processo::factory()->create();
        $processoA->contatos()->attach($comProcessos->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);
        $processoB->contatos()->attach($duplicado->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);
        $duplicado->telefones()->create(['numero' => '21999990000', 'principal' => true]);
        PastaOneDrive::query()->create([
            'referencia_type' => 'contato', 'referencia_id' => $duplicado->id, 'tipo' => PastaOneDrive::PRINCIPAL,
            'drive_id' => 'd', 'item_id' => 'pasta-n079', 'nome' => 'N079 - FABIO ALEXANDRE SIMÕES LEITE',
        ]);

        $resultado = app(UniaoDeContatos::class)->unirDuplicados();

        $this->assertSame(1, $resultado['grupos']);
        $this->assertSame(1, $resultado['unidos']);
        // Empate em processos (1 a 1): o principal é o que tem pasta, então o "duplicado" com pasta fica.
        $this->assertSame(1, Contato::query()->where('nome_busca', 'fabio alexandre simoes leite')->count());
        $this->assertSame(2, $duplicado->processos()->count());
        $this->assertSame(1, $duplicado->telefones()->count());
        $this->assertSame('N079', $duplicado->fresh()->codigo_pasta);
        $this->assertSame($duplicado->id, PastaOneDrive::query()->where('item_id', 'pasta-n079')->value('referencia_id'));
        $this->assertSoftDeleted('contatos', ['id' => $comProcessos->id, 'motivo_exclusao' => "Unido ao cadastro #{$duplicado->id} (mesmo nome na importação do Astrea)"]);
    }

    public function test_vinculo_repetido_no_mesmo_processo_nao_quebra_a_uniao(): void
    {
        $qualificacao = Qualificacao::factory()->create(['representa_cliente' => true]);
        $principal = Contato::factory()->create(['nome' => 'Maria Souza']);
        $duplicado = Contato::factory()->create(['nome' => 'Maria Souza']);
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($principal->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);
        $processo->contatos()->attach($duplicado->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);

        app(UniaoDeContatos::class)->unirDuplicados();

        $this->assertSame(1, DB::table('processo_contato')->where('processo_id', $processo->id)->count());
        $this->assertSame($principal->id, (int) DB::table('processo_contato')->where('processo_id', $processo->id)->value('contato_id'));
    }

    public function test_empresa_ligada_a_si_mesma_e_removida(): void
    {
        $principal = Contato::factory()->pessoaJuridica()->create(['nome' => 'Vidacor Serviços Médicos Ltda.']);
        $duplicado = Contato::factory()->pessoaJuridica()->create(['nome' => 'Vidacor Serviços Médicos Ltda.']);
        DB::table('contato_empresa')->insert(['contato_id' => $duplicado->id, 'empresa_id' => $principal->id, 'principal' => true]);

        app(UniaoDeContatos::class)->unirDuplicados();

        $this->assertSame(0, DB::table('contato_empresa')->count());
    }

    public function test_simular_nao_grava(): void
    {
        Contato::factory()->create(['nome' => 'Ana Lima']);
        Contato::factory()->create(['nome' => 'Ana Lima']);

        $resultado = app(UniaoDeContatos::class)->unirDuplicados(simular: true);

        $this->assertSame(['grupos' => 1, 'unidos' => 1, 'pastasMantidas' => 0], $resultado);
        $this->assertSame(2, Contato::query()->where('nome_busca', 'ana lima')->count());
    }
}
