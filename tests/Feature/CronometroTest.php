<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronometroTest extends TestCase
{
    use RefreshDatabase;

    public function test_parar_sem_cronometro_ativo_avisa_em_vez_de_dar_erro(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->post(route('cronometro.parar'))
            ->assertRedirect()
            ->assertSessionHasErrors('cronometro');
    }
}
