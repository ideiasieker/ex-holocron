<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificacaoNavegacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_marcar_como_lida_na_leitura_abre_a_proxima_nao_lida(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $usuario->notify(new Aviso('tarefa', 'Primeira', 'a'));
        $usuario->notify(new Aviso('tarefa', 'Segunda', 'b'));
        $usuario->notify(new Aviso('tarefa', 'Terceira', 'c'));

        $ids = $usuario->notifications()->orderBy('id')->pluck('id')->all();
        DB::table('notifications')->where('id', $ids[0])->update(['created_at' => now()->subMinutes(3)->toDateTimeString()]);
        DB::table('notifications')->where('id', $ids[1])->update(['created_at' => now()->subMinutes(2)->toDateTimeString()]);
        DB::table('notifications')->where('id', $ids[2])->update(['created_at' => now()->subMinutes(1)->toDateTimeString()]);

        // Lista: a mais nova primeiro. Marcar o meio como lida abre a mais antiga, ainda não lida.
        $this->actingAs($usuario)->post(route('notificacoes.lida', $ids[1]), ['seguir' => '1'])
            ->assertRedirect(route('notificacoes.index', ['sel' => $ids[0]]));

        $this->assertNotNull($usuario->notifications()->whereKey($ids[1])->first()->read_at);
    }

    public function test_leitura_mostra_anterior_e_proxima(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $usuario->notify(new Aviso('tarefa', 'Antiga', 'a'));
        $usuario->notify(new Aviso('tarefa', 'Meio', 'b'));
        $usuario->notify(new Aviso('tarefa', 'Nova', 'c'));

        $ids = $usuario->notifications()->orderBy('id')->pluck('id')->all();

        $this->actingAs($usuario)->get(route('notificacoes.show', $ids[1]))
            ->assertOk()
            ->assertSee(route('notificacoes.show', $ids[0]), false)
            ->assertSee(route('notificacoes.show', $ids[2]), false);
    }
}
