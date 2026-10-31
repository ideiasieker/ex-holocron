<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\Polo;
use App\Enums\SituacaoPrazo;
use App\Models\Area;
use App\Models\EstadoPrazo;
use App\Models\Etiqueta;
use App\Models\Qualificacao;
use App\Models\Tratamento;
use App\Models\User;
use Database\Seeders\AreasSeeder;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListasAuxiliaresTest extends TestCase
{
    use RefreshDatabase;

    private function entrarComoAdministrador(): User
    {
        return $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
    }

    /**
     * @return array<string, array{0: Perfil}>
     */
    public static function perfisSemAcesso(): array
    {
        return [
            'advogado principal' => [Perfil::AdvogadoPrincipal],
            'advogado' => [Perfil::Advogado],
            'financeiro' => [Perfil::Financeiro],
            'atendimento' => [Perfil::Atendimento],
        ];
    }

    #[DataProvider('perfisSemAcesso')]
    public function test_so_administrador_ve_as_listas(Perfil $perfil): void
    {
        $this->entrarComDoisFatores(User::factory()->comDoisFatores()->create(['perfil' => $perfil]));

        $this->get(route('configuracoes.listas.index', 'areas'))->assertForbidden();
        $this->post(route('configuracoes.listas.store', 'areas'), ['nome' => 'Ambiental'])->assertForbidden();
        $this->assertFalse(Area::query()->where('nome', 'Ambiental')->exists());
    }

    public function test_administrador_ve_as_tres_listas_e_o_atalho_no_menu(): void
    {
        $this->seed(AreasSeeder::class);
        $this->entrarComoAdministrador();

        $this->get(route('configuracoes.listas.inicio'))->assertRedirect(route('configuracoes.listas.index', 'areas'));
        $this->get(route('configuracoes.listas.index', 'areas'))->assertOk()->assertSee('Trabalhista')->assertSee('Qualificações');
        $this->get(route('configuracoes.listas.index', 'tratamentos'))->assertOk();
        $this->get(route('configuracoes.listas.index', 'qualificacoes'))->assertOk();
        $this->get(route('configuracoes.listas.index', 'inexistente'))->assertNotFound();
        $this->get('/')->assertSee(route('configuracoes.listas.inicio'));
    }

    public function test_administrador_inclui_edita_desativa_e_exclui(): void
    {
        $this->entrarComoAdministrador();

        $this->post(route('configuracoes.listas.store', 'tratamentos'), ['nome' => 'Dra.'])
            ->assertRedirect(route('configuracoes.listas.index', 'tratamentos'));
        $tratamento = Tratamento::query()->where('nome', 'Dra.')->sole();

        $this->put(route('configuracoes.listas.update', ['tratamentos', $tratamento->id]), ['nome' => 'Doutora'])
            ->assertSessionHasNoErrors();
        $tratamento->refresh();
        $this->assertSame('Doutora', $tratamento->nome);
        $this->assertFalse($tratamento->ativo);

        $this->delete(route('configuracoes.listas.destroy', ['tratamentos', $tratamento->id]))->assertSessionHasErrors('motivo');
        $this->delete(route('configuracoes.listas.destroy', ['tratamentos', $tratamento->id]), ['motivo' => 'Não usado']);
        $this->assertSoftDeleted($tratamento);
    }

    public function test_nao_aceita_nome_repetido_mesmo_com_acento_diferente(): void
    {
        $this->seed(AreasSeeder::class);
        $this->entrarComoAdministrador();

        $this->post(route('configuracoes.listas.store', 'areas'), ['nome' => 'civel'])
            ->assertSessionHasErrors(['nome' => '"Cível" já existe na lista.']);

        $this->assertSame(1, Area::query()->where('nome_busca', 'civel')->count());
    }

    public function test_qualificacao_guarda_polo_e_se_torna_cliente(): void
    {
        $this->entrarComoAdministrador();

        $this->post(route('configuracoes.listas.store', 'qualificacoes'), [
            'nome' => 'Litisconsorte',
            'polo' => Polo::Ativo->value,
            'representa_cliente' => '1',
        ]);

        $qualificacao = Qualificacao::query()->where('nome', 'Litisconsorte')->sole();
        $this->assertSame(Polo::Ativo, $qualificacao->polo);
        $this->assertTrue($qualificacao->representa_cliente);
    }

    public function test_estados_do_prazo_aceitam_novos_e_protegem_os_do_sistema(): void
    {
        $this->entrarComoAdministrador();

        $this->get(route('configuracoes.listas.index', 'estados-prazo'))->assertOk()->assertSee('Cumprido')->assertSee('Do sistema');

        $this->post(route('configuracoes.listas.store', 'estados-prazo'), ['nome' => 'Aguardando protocolo'])->assertSessionHasNoErrors();
        $novo = EstadoPrazo::query()->where('nome', 'Aguardando protocolo')->sole();
        $this->assertFalse($novo->eDoSistema());

        $perdido = EstadoPrazo::doSistema(SituacaoPrazo::Perdido);

        $this->put(route('configuracoes.listas.update', ['estados-prazo', $perdido->id]), ['nome' => 'Perdido (vencido)', 'ativo' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Perdido (vencido)', $perdido->fresh()->nome);

        $this->put(route('configuracoes.listas.update', ['estados-prazo', $perdido->id]), ['nome' => 'Perdido'])
            ->assertSessionHasErrors('nome');
        $this->delete(route('configuracoes.listas.destroy', ['estados-prazo', $perdido->id]), ['motivo' => 'Teste'])
            ->assertSessionHasErrors('nome');

        $this->assertTrue($perdido->fresh()->ativo);
        $this->assertNotSoftDeleted($perdido);

        $this->delete(route('configuracoes.listas.destroy', ['estados-prazo', $novo->id]), ['motivo' => 'Não usado']);
        $this->assertSoftDeleted($novo);
    }

    public function test_nao_desativa_nem_exclui_a_unica_qualificacao_de_cliente(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $this->entrarComoAdministrador();
        $cliente = Qualificacao::query()->where('nome', 'Cliente')->sole();

        $this->put(route('configuracoes.listas.update', ['qualificacoes', $cliente->id]), ['nome' => 'Cliente', 'representa_cliente' => '1'])
            ->assertSessionHasErrors('nome');
        $this->delete(route('configuracoes.listas.destroy', ['qualificacoes', $cliente->id]), ['motivo' => 'Teste'])
            ->assertSessionHasErrors('nome');

        $this->assertTrue($cliente->fresh()->ativo);
        $this->assertNotSoftDeleted($cliente);
    }

    public function test_etiqueta_tem_cor_escolhida_pelo_administrador(): void
    {
        $this->entrarComoAdministrador();

        $this->post(route('configuracoes.listas.store', 'etiquetas'), ['nome' => 'Urgente', 'cor' => '#CE0000'])->assertRedirect();
        $etiqueta = Etiqueta::query()->where('nome', 'Urgente')->firstOrFail();
        $this->assertSame('#CE0000', $etiqueta->cor);
        $this->assertSame('#FFFFFF', $etiqueta->corDoTexto());

        $this->put(route('configuracoes.listas.update', ['etiquetas', $etiqueta->id]), ['nome' => 'Urgente', 'cor' => 'vermelho', 'ativo' => 1])->assertSessionHasErrors('cor');
        $this->put(route('configuracoes.listas.update', ['etiquetas', $etiqueta->id]), ['nome' => 'Urgente', 'cor' => '#F5E663', 'ativo' => 1])->assertRedirect();
        $this->assertSame('#F5E663', $etiqueta->fresh()->cor);

        $this->get(route('configuracoes.listas.index', 'etiquetas'))->assertOk()->assertSee('background-color: #F5E663', false);
    }
}
