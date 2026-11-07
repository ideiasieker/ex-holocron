<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificacaoFiltroTipoTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtro_de_tipo_mostra_so_alertas_de_nome_duplicado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Notification::send($admin, new Aviso('nome_duplicado', 'Alerta de nome XYZ', 'Confira'));
        Notification::send($admin, new Aviso('outro', 'Outro aviso ABC', 'Mensagem'));
        $admin->unreadNotifications()->where('data->tipo', 'outro')->update(['read_at' => now()]);
        $this->actingAs($admin);

        $this->get(route('notificacoes.index', ['tipo' => 'nome_duplicado']))
            ->assertOk()
            ->assertSee('Alerta de nome XYZ')
            ->assertDontSee('Outro aviso ABC');
    }
}
