<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappConfiguracao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WhatsappConfiguracaoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->administrador()->semDoisFatores()->create();
    }

    public function test_token_e_segredo_ficam_criptografados_e_nao_voltam_para_a_tela(): void
    {
        $this->actingAs($this->admin)->put(route('configuracoes.whatsapp.salvar'), [
            'phone_number_id' => '1234567890',
            'access_token' => 'TOKEN-SECRETO-123',
            'app_secret' => 'SEGREDO-APP-456',
        ])->assertRedirect(route('configuracoes.whatsapp'));

        $bruto = DB::table('whatsapp_configuracoes')->value('access_token');
        $this->assertNotSame('TOKEN-SECRETO-123', $bruto);
        $this->assertSame('TOKEN-SECRETO-123', WhatsappConfiguracao::atual()->access_token);

        $this->actingAs($this->admin)
            ->get(route('configuracoes.whatsapp'))
            ->assertOk()
            ->assertDontSee('TOKEN-SECRETO-123')
            ->assertDontSee('SEGREDO-APP-456')
            ->assertSee('1234567890');
    }

    public function test_campo_de_segredo_em_branco_mantem_o_valor_salvo(): void
    {
        WhatsappConfiguracao::atual()->update(['access_token' => 'TOKEN-ANTIGO']);

        $this->actingAs($this->admin)->put(route('configuracoes.whatsapp.salvar'), [
            'phone_number_id' => '999',
            'access_token' => '',
        ]);

        $config = WhatsappConfiguracao::atual();
        $this->assertSame('TOKEN-ANTIGO', $config->access_token);
        $this->assertSame('999', $config->phone_number_id);
    }
}
