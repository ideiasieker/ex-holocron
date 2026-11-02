<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\ConexaoGoogle;
use App\Models\Contato;
use App\Models\ContatoTelefone;
use App\Models\User;
use App\Services\MeetAtendimento;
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

    public function test_sem_link_o_meet_e_criado_automaticamente_ao_salvar(): void
    {
        Http::fake(['www.googleapis.com/calendar/v3/*' => Http::response(['hangoutLink' => 'https://meet.google.com/xyz-abcd-efg'])]);

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados(['realizado_em' => now()->addDays(3)->format('Y-m-d\TH:i')]))
            ->assertSessionHasNoErrors();

        $this->assertSame('https://meet.google.com/xyz-abcd-efg', Atendimento::query()->sole()->link_meet);
        Http::assertSentCount(1);
    }

    public function test_com_link_preenchido_nao_cria_outro_meet(): void
    {
        Http::fake();

        $this->actingAs($this->advogado)->post(route('atendimentos.store'), $this->dados(['link_meet' => 'https://meet.google.com/aaa-bbbb-ccc']))
            ->assertSessionHasNoErrors();

        $this->assertSame('https://meet.google.com/aaa-bbbb-ccc', Atendimento::query()->sole()->link_meet);
        Http::assertNothingSent();
    }

    public function test_busca_a_gravacao_da_reuniao_e_grava_no_atendimento(): void
    {
        Http::fake(fn ($pedido) => str_contains($pedido->url(), '/recordings')
            ? Http::response(['recordings' => [['driveDestination' => ['exportUri' => 'https://drive.google.com/file/d/GRAV/view']]]])
            : Http::response(['conferenceRecords' => [['name' => 'conferenceRecords/REC1']]]));
        $atendimento = Atendimento::query()->create([
            'modalidade' => 'virtual', 'realizado_em' => now()->subHour(), 'link_meet' => 'https://meet.google.com/abc-defg-hij',
            'descricao' => 'Reunião de teste',
        ]);

        $link = app(MeetAtendimento::class)->buscarGravacao($atendimento);

        $this->assertSame('https://drive.google.com/file/d/GRAV/view', $link);
        $this->assertSame('https://drive.google.com/file/d/GRAV/view', $atendimento->fresh()->link_gravacao);
    }

    public function test_gravacao_aparece_no_caso_e_no_processo_de_origem(): void
    {
        $atendimento = Atendimento::query()->create([
            'modalidade' => 'virtual', 'realizado_em' => now()->subHour(), 'link_meet' => 'https://meet.google.com/abc-defg-hij',
            'link_gravacao' => 'https://drive.google.com/file/d/GRAV/view', 'descricao' => 'Reunião de origem',
        ]);
        $caso = Caso::factory()->create(['atendimento_id' => $atendimento->id]);

        $this->actingAs($this->advogado)->get(route('casos.show', $caso))
            ->assertOk()->assertSee('https://drive.google.com/file/d/GRAV/view', false);
    }

    public function test_falta_de_permissao_do_meet_pede_reconexao(): void
    {
        Http::fake(['meet.googleapis.com/v2/*' => Http::response(['error' => 'insufficient'], 403)]);
        $atendimento = Atendimento::query()->create([
            'modalidade' => 'virtual', 'realizado_em' => now()->subHour(), 'link_meet' => 'https://meet.google.com/abc-defg-hij', 'descricao' => 'X',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('reconectada');
        app(MeetAtendimento::class)->buscarGravacao($atendimento);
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
