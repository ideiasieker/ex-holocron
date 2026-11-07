<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SinoNotificacoesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notificacao_lida_sai_do_sino(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        Notification::send($advogado, new Aviso('teste', 'Aviso de teste sino', 'Mensagem'));
        $this->actingAs($advogado);

        $this->get(route('processos.index'))->assertSee('Aviso de teste sino');

        $notificacao = $advogado->unreadNotifications()->sole();
        $this->post(route('notificacoes.lida', $notificacao->id))->assertRedirect();

        $this->get(route('processos.index'))->assertDontSee('Aviso de teste sino');
    }
}
