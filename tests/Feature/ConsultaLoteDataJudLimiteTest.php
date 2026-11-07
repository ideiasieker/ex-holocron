<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Models\User;
use App\Services\ConsultaProcessual;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaLoteDataJudLimiteTest extends TestCase
{
    use RefreshDatabase;

    private function cnj(string $sequencial): string
    {
        $resto = '20238190068';

        return preg_replace('/\D/', '', $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto);
    }

    public function test_lote_para_no_primeiro_429_e_pausa_os_restantes(): void
    {
        Http::fake(function (Request $requisicao) {
            if (str_contains($requisicao->url(), 'datajud')) {
                return Http::response(['erro' => 'limite'], 429);
            }

            return Http::response(['count' => 0, 'items' => []]);
        });

        $usuario = User::factory()->create();
        $primeiro = $this->cnj('0805514');
        $segundo = $this->cnj('0805525');
        $registro = ConsultaProcessualRegistro::query()->create([
            'user_id' => $usuario->id,
            'tipos' => ['cnj'],
            'parametros' => ['tribunal' => null],
            'status' => 'pendente',
            'itens' => [
                $primeiro => ['numero_cnj' => $primeiro, 'status' => 'na_fila'],
                $segundo => ['numero_cnj' => $segundo, 'status' => 'na_fila'],
            ],
        ]);

        (new ConsultarLoteCnj($registro->id))->handle(app(ConsultaProcessual::class));

        $registro->refresh();
        $this->assertSame('interrompida', $registro->status);
        $this->assertSame('erro', $registro->itens[$primeiro]['status']);
        $this->assertSame('pausado', $registro->itens[$segundo]['status']);
        $this->assertSame(1, collect(Http::recorded())->filter(fn (array $par): bool => str_contains($par[0]->url(), 'datajud'))->count());
    }
}
