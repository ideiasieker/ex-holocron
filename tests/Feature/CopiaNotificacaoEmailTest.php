<?php

namespace Tests\Feature;

use App\Jobs\EnviarCopiaNotificacao;
use App\Mail\CopiaNotificacao;
use App\Models\User;
use App\Models\UsuarioEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CopiaNotificacaoEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_copia_vai_so_para_os_pessoais_marcados_e_nunca_para_o_acesso(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana.acesso@djuric.test']);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana.pessoal@gmail.test', 'receber_copia' => true]);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana.sem@gmail.test', 'receber_copia' => false]);

        EnviarCopiaNotificacao::dispatchSync($ana->id, 'Prazo amanhã', 'Revise o prazo do processo.', null);

        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $m) => $m->hasTo('ana.pessoal@gmail.test') && ! $m->hasTo('ana.acesso@djuric.test') && ! $m->hasTo('ana.sem@gmail.test'));
    }

    public function test_sem_pessoal_marcado_nao_envia_nada(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create();
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana.sem@gmail.test', 'receber_copia' => false]);

        EnviarCopiaNotificacao::dispatchSync($ana->id, 'Oi', 'Texto', null);

        Mail::assertNothingSent();
    }

    public function test_usuario_cadastra_e_alterna_copia_e_remove_com_motivo(): void
    {
        $ana = User::factory()->semDoisFatores()->create();

        $this->actingAs($ana)->post(route('perfil.emails.store'), ['email' => 'Ana.Pessoal@GMAIL.test', 'receber_copia' => 1])->assertRedirect();
        $item = UsuarioEmail::query()->where('usuario_id', $ana->id)->sole();
        $this->assertSame('ana.pessoal@gmail.test', $item->email);
        $this->assertTrue($item->receber_copia);

        $this->actingAs($ana)->post(route('perfil.emails.copia', $item))->assertRedirect();
        $this->assertFalse($item->fresh()->receber_copia);

        $this->actingAs($ana)->post(route('perfil.emails.excluir', $item), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->actingAs($ana)->post(route('perfil.emails.excluir', $item), ['motivo' => 'Não uso mais'])->assertRedirect();
        $this->assertSoftDeleted('usuario_emails', ['id' => $item->id]);
    }

    public function test_nao_altera_email_de_outro_usuario(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $bruno = User::factory()->semDoisFatores()->create();
        $item = UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@gmail.test', 'receber_copia' => true]);

        $this->actingAs($bruno)->post(route('perfil.emails.copia', $item))->assertNotFound();
        $this->assertTrue($item->fresh()->receber_copia);
    }
}
