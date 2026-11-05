<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailAnexosComputadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_email_aceita_anexos_do_computador(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('mensagens.email.novo'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('anexos_arquivos[]', false);
    }
}
