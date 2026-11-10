<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Models\Processo;
use App\Models\User;
use App\Services\ConsultaProcessual;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaLoteCnjTest extends TestCase
{
    use RefreshDatabase;

    private function cnj(string $sequencial): string
    {
        $resto = '20238190068';

        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    private function entrar(): User
    {
        $this->entrarComDoisFatores();

        return auth()->user();
    }

    /**
     * @param  array<int, string>  $numeros
     */
    private function registro(User $usuario, array $numeros, ?string $tribunal = null): ConsultaProcessualRegistro
    {
        return ConsultaProcessualRegistro::query()->create([
            'user_id' => $usuario->id,
            'tipos' => ['cnj'],
            'parametros' => ['tribunal' => $tribunal],
            'status' => 'pendente',
            'itens' => collect($numeros)->mapWithKeys(fn (string $n): array => [$n => ['numero_cnj' => $n, 'status' => 'na_fila']])->all(),
        ]);
    }

    public function test_lote_cria_registro_e_enfileira_sem_duplicar(): void
    {
        Bus::fake();
        $this->entrar();
        $numero = $this->cnj('0805514');

        $this->post(route('processos.consulta.lote.store'), ['tipos' => ['cnj'], 'numeros' => $numero.', '.$numero.' '.$this->cnj('0805525')])
            ->assertRedirect();

        $registro = ConsultaProcessualRegistro::query()->sole();
        $this->assertCount(2, $registro->itens);
        Bus::assertDispatched(ConsultarLoteCnj::class, fn (ConsultarLoteCnj $job): bool => $job->registroId === $registro->id);
    }

    public function test_lote_recusa_mais_de_quarenta_numeros(): void
    {
        Bus::fake();
        $this->entrar();
        $numeros = collect(range(1, 41))->map(fn (int $i): string => $this->cnj(str_pad((string) $i, 7, '0', STR_PAD_LEFT)))->implode(',');

        $this->post(route('processos.consulta.lote.store'), ['tipos' => ['cnj'], 'numeros' => $numeros])->assertSessionHasErrors('numeros');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }

    public function test_lote_sem_numero_valido_pede_correcao(): void
    {
        Bus::fake();
        $this->entrar();

        $this->post(route('processos.consulta.lote.store'), ['tipos' => ['cnj'], 'numeros' => 'abc 123'])->assertSessionHasErrors('numeros');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
    }

    public function test_job_grava_resultado_no_registro_e_conclui(): void
    {
        $usuario = $this->entrar();
        $digitos = preg_replace('/\D/', '', $this->cnj('0805514'));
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
        $registro = $this->registro($usuario, [$digitos]);

        (new ConsultarLoteCnj($registro->id))->handle(app(ConsultaProcessual::class));

        $registro->refresh();
        $this->assertSame('concluida', $registro->status);
        $this->assertNotNull($registro->concluida_em);
        $this->assertSame('pronto', $registro->itens[$digitos]['status']);
        $this->assertSame('TJRJ', $registro->itens[$digitos]['resumo']['tribunal']);
    }

    public function test_acompanhamento_mostra_processo_ja_cadastrado_com_link(): void
    {
        $usuario = $this->entrar();
        $digitos = preg_replace('/\D/', '', $this->cnj('0805514'));
        $processo = Processo::factory()->create(['numero_cnj' => $digitos]);
        $registro = $this->registro($usuario, [$digitos]);
        $registro->update(['status' => 'concluida', 'itens' => [$digitos => ['numero_cnj' => $digitos, 'status' => 'pronto', 'resumo' => ['tribunal' => 'TJRJ']]]]);

        $this->get(route('processos.consulta', ['lote' => $registro->codigo_publico]))
            ->assertOk()
            ->assertSee('Já cadastrado')
            ->assertDontSee(route('processos.show', $processo));
    }

    public function test_consulta_de_outro_usuario_retorna_404(): void
    {
        $outro = User::factory()->create();
        $registro = $this->registro($outro, [preg_replace('/\D/', '', $this->cnj('0805514'))]);
        $this->entrar();

        $this->get(route('processos.consulta.lote', $registro->codigo_publico))->assertNotFound();
    }

    public function test_lote_inexistente_retorna_404(): void
    {
        $this->entrar();

        $this->get(route('processos.consulta.lote', '00000000-0000-4000-8000-000000000000'))->assertNotFound();
    }
}
