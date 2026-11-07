<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\Processo;
use App\Models\User;
use App\Services\ConsultaProcessual;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsultaLoteCnjTest extends TestCase
{
    use RefreshDatabase;

    private function cnj(string $sequencial): string
    {
        $resto = '20238190068';

        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    private function administrador(): User
    {
        $this->entrarComDoisFatores();

        return auth()->user();
    }

    public function test_lote_enfileira_numeros_validos_sem_duplicar(): void
    {
        Bus::fake();
        $numero = $this->cnj('0805514');

        $this->actingAs($this->administrador())
            ->post(route('processos.consulta.lote.store'), ['numeros' => $numero.', '.$numero.' '.$this->cnj('0805525')])
            ->assertRedirect();

        Bus::assertDispatched(ConsultarLoteCnj::class, fn (ConsultarLoteCnj $job): bool => count($job->numeros) === 2);
    }

    public function test_lote_recusa_mais_de_quarenta_numeros(): void
    {
        Bus::fake();
        $numeros = collect(range(1, 41))->map(fn (int $i): string => $this->cnj(str_pad((string) $i, 7, '0', STR_PAD_LEFT)))->implode(',');

        $this->actingAs($this->administrador())
            ->post(route('processos.consulta.lote.store'), ['numeros' => $numeros])
            ->assertSessionHasErrors('numeros');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }

    public function test_lote_sem_numero_valido_pede_correcao(): void
    {
        Bus::fake();

        $this->actingAs($this->administrador())
            ->post(route('processos.consulta.lote.store'), ['numeros' => 'abc 123'])
            ->assertSessionHasErrors('numeros');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }

    public function test_job_registra_resultado_e_marca_concluido(): void
    {
        $numero = $this->cnj('0805514');
        $digitos = preg_replace('/\D/', '', $numero);
        Http::fake(function (Request $requisicao) use ($digitos) {
            if (str_contains($requisicao->url(), 'datajud')) {
                return Http::response(['hits' => ['hits' => [['_source' => [
                    'tribunal' => 'TJRJ',
                    'classe' => ['nome' => 'Recurso Inominado Cível'],
                    'orgaoJulgador' => ['nome' => '5ª Turma Recursal'],
                ]]]]]);
            }

            return Http::response(['count' => 1, 'items' => [[
                'numero_processo' => $digitos,
                'siglaTribunal' => 'TJRJ',
                'nomeOrgao' => 'Juizado',
                'nomeClasse' => 'Classe DJEN',
                'data_disponibilizacao' => '2026-09-18',
                'tipoComunicacao' => 'Intimação',
            ]]]);
        });

        $loteId = (string) Str::uuid();
        Cache::put(ConsultarLoteCnj::chave($loteId), ['concluido' => false, 'itens' => []]);

        (new ConsultarLoteCnj($loteId, [$digitos]))->handle(app(ConsultaProcessual::class));

        $estado = Cache::get(ConsultarLoteCnj::chave($loteId));
        $this->assertTrue($estado['concluido']);
        $this->assertSame('pronto', $estado['itens'][$digitos]['status']);
        $this->assertSame('TJRJ', $estado['itens'][$digitos]['resumo']['tribunal']);
    }

    public function test_acompanhamento_mostra_processo_ja_cadastrado_com_link(): void
    {
        $administrador = $this->administrador();
        $numero = $this->cnj('0805514');
        $digitos = preg_replace('/\D/', '', $numero);
        $processo = Processo::factory()->create(['numero_cnj' => $digitos]);

        $loteId = (string) Str::uuid();
        Cache::put(ConsultarLoteCnj::chave($loteId), [
            'concluido' => true,
            'itens' => [$digitos => ['numero_cnj' => $digitos, 'status' => 'pronto', 'resumo' => ['tribunal' => 'TJRJ']]],
        ]);

        $this->actingAs($administrador)
            ->get(route('processos.consulta.lote', $loteId))
            ->assertOk()
            ->assertSee(route('processos.show', $processo));
    }

    public function test_lote_inexistente_retorna_404(): void
    {
        $this->actingAs($this->administrador())
            ->get(route('processos.consulta.lote', '00000000-0000-4000-8000-000000000000'))
            ->assertNotFound();
    }
}
