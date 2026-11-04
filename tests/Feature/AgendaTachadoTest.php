<?php

namespace Tests\Feature;

use App\Support\CoresAgenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgendaTachadoTest extends TestCase
{
    use RefreshDatabase;

    private function item(string $status, bool $cancelado = false): array
    {
        return [
            'tipo' => 'prazo', 'titulo' => 'Contestação', 'detalhe' => null, 'alerta' => null,
            'dia_inteiro' => false, 'inicio' => Carbon::parse('2026-11-05 10:00'), 'url' => '/prazos/1',
            'status' => $status, 'cancelado' => $cancelado, 'situacao' => 'Concluído',
        ];
    }

    public function test_cor_do_texto_por_situacao(): void
    {
        $atrasado = ['tipo' => 'prazo', 'inicio' => today()->subDay(), 'status' => 'aberto'];
        $hoje = ['tipo' => 'prazo', 'inicio' => today(), 'status' => 'aberto'];
        $futuro = ['tipo' => 'prazo', 'inicio' => today()->addDay(), 'status' => 'aberto'];
        $concluido = ['tipo' => 'prazo', 'inicio' => today()->subDay(), 'status' => 'concluido'];

        $this->assertSame('#B91C1C', CoresAgenda::corDoTextoDoItem($atrasado));
        $this->assertSame('#15803D', CoresAgenda::corDoTextoDoItem($hoje));
        $this->assertNull(CoresAgenda::corDoTextoDoItem($futuro));
        $this->assertSame('#9CA3AF', CoresAgenda::corDoTextoDoItem($concluido));
    }

    public function test_item_concluido_ou_encerrado_fica_tachado(): void
    {
        $concluido = view('agenda.partes.item', ['item' => $this->item('concluido')])->render();
        $cancelado = view('agenda.partes.item', ['item' => $this->item('cancelado', true)])->render();
        $aberto = view('agenda.partes.item', ['item' => $this->item('aberto')])->render();

        $this->assertStringContainsString('line-through', $concluido);
        $this->assertStringContainsString('line-through', $cancelado);
        $this->assertStringNotContainsString('line-through', $aberto);
    }
}
