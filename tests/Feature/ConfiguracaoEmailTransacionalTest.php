<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Mail\ResumoDiario;
use App\Models\Audiencia;
use App\Models\ConfiguracaoEmail;
use App\Models\User;
use App\Models\UsuarioEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConfiguracaoEmailTransacionalTest extends TestCase
{
    use RefreshDatabase;

    private function dados(array $extra = []): array
    {
        return array_merge([
            'servidor' => 'smtp.hostinger.com', 'porta' => 465, 'criptografia' => 'ssl', 'usuario' => 'avisos@djuricadvocacia.com.br',
            'senha' => 'senha-forte-de-teste', 'remetente_endereco' => 'avisos@djuricadvocacia.com.br', 'remetente_nome' => 'Holocron Djuric', 'ativo' => 1,
        ], $extra);
    }

    public function test_administrador_salva_e_a_senha_fica_criptografada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados())->assertRedirect();

        $config = ConfiguracaoEmail::atual();
        $this->assertSame('senha-forte-de-teste', $config->senha);
        $this->assertStringNotContainsString('senha-forte-de-teste', (string) \DB::table('configuracoes_email')->value('senha'));
    }

    public function test_senha_em_branco_mantem_a_atual(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados());

        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados(['senha' => '', 'porta' => 587]))->assertRedirect();

        $this->assertSame('senha-forte-de-teste', ConfiguracaoEmail::atual()->senha);
        $this->assertSame(587, ConfiguracaoEmail::atual()->porta);
    }

    public function test_advogado_nao_acessa_a_configuracao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.email-transacional.index'))->assertForbidden();
    }

    public function test_resumo_so_sai_quando_o_transacional_esta_ativo(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create();
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@gmail.test', 'receber_copia' => true]);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($ana->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();
        Mail::assertNothingSent();

        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();
        Mail::assertSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo('ana@gmail.test'));
    }
}
