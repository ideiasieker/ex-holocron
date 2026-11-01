<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Atendimento;
use App\Models\ConexaoGoogle;
use App\Models\Contato;
use App\Models\ContatoTelefone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MeetAtendimentoTest extends TestCase
{
    use RefreshDatabase;

    private User $advogado;

    private Contato $maria;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'id-de-teste',
            'services.google.client_secret' => 'segredo-de-teste',
            'services.google.redirect_uri' => 'https://holocron-dev.djuricadvocacia.com.br/configuracoes/integracoes/google/retorno',
        ]);
        ConexaoGoogle::query()->create(['conta_email' => 'escritorio@djuricadvocacia.com.br', 'refresh_token' => 'r', 'access_token' => 'a', 'expira_em' => now()->addHour()]);

        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->maria = Contato::factory()->create(['nome' => 'Maria Conceição']);
        ContatoTelefone::query()->create(['contato_id' => $this->maria->id, 'numero' => '21998765432', 'whatsapp' => true, 'principal' => true]);
    }

    private function dados(array $extra = []): array
    {
        return [
            'realizado_em' => '2026-11-10T10:00',
            'modalidade' => 'virtual',
            'descricao' => 'Atendimento por videochamada.',
            'contatos' => [$this->maria->id],
            'contato_principal' => $this->maria->id,
            'responsaveis' => [$this->advogado->id],
            ...$extra,
        ];
    }

    public function test_cria_link_do_meet_e_convida_so_os_responsaveis(): void
    {
        Http::fake(['www.googleapis.com/calendar/v3/*' => Http::response(['hangoutLink' => 'https://meet.google.com/abc-defg-hij'])]);

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados(['criar_meet' => '1']))
            ->assertSessionHasNoErrors();

        $atendimento = Atendimento::query()->sole();
        $this->assertSame('https://meet.google.com/abc-defg-hij', $atendimento->link_meet);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'conferenceDataVersion=1') && str_contains($req->body(), $this->advogado->email));
        Http::assertSentCount(1);
    }

    public function test_sem_marcar_a_opcao_nao_chama_o_google(): void
    {
        Http::fake();

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados())->assertSessionHasNoErrors();

        $this->assertNull(Atendimento::query()->sole()->link_meet);
        Http::assertNothingSent();
    }

    public function test_presencial_nao_cria_meet_mesmo_marcado(): void
    {
        Http::fake();

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados(['modalidade' => 'presencial', 'criar_meet' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull(Atendimento::query()->sole()->link_meet);
        Http::assertNothingSent();
    }

    public function test_falha_do_google_mantem_o_atendimento_e_avisa(): void
    {
        Http::fake(['www.googleapis.com/calendar/v3/*' => Http::response(['error' => 'x'], 403)]);

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados(['criar_meet' => '1']))
            ->assertSessionHas('erro_meet');

        $atendimento = Atendimento::query()->sole();
        $this->assertNull($atendimento->link_meet);
        $this->assertSame('Atendimento por videochamada.', $atendimento->descricao);
    }
}
