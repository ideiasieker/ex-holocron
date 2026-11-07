<?php

namespace Tests\Feature;

use App\Services\ConsultaProcessual;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaProcessualTest extends TestCase
{
    use RefreshDatabase;

    private function cnj(string $sequencial, string $resto): string
    {
        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    /**
     * @return array<string, mixed>
     */
    private function comunicacao(string $numeroCnj, string $data, string $tipo = 'Intimação', string $orgao = '1ª Vara Cível'): array
    {
        $digitos = preg_replace('/\D/', '', $numeroCnj);

        return [
            'numero_processo' => $digitos,
            'numeroprocessocommascara' => NumeroCnj::formatar($digitos),
            'siglaTribunal' => 'TJRJ',
            'nomeOrgao' => $orgao,
            'nomeClasse' => 'Procedimento Comum',
            'data_disponibilizacao' => $data,
            'tipoComunicacao' => $tipo,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $porOab
     * @param  array<int, array<string, mixed>>  $porNumero
     */
    private function fakeTribunais(array $porOab, array $porNumero, ?array $capa = null): void
    {
        Http::fake(function (Request $requisicao) use ($porOab, $porNumero, $capa) {
            if (str_contains($requisicao->url(), 'datajud')) {
                return $capa === null
                    ? Http::response(['hits' => ['hits' => []]])
                    : Http::response(['hits' => ['hits' => [['_source' => $capa]]]]);
            }

            parse_str((string) parse_url($requisicao->url(), PHP_URL_QUERY), $query);
            $itens = isset($query['numeroOab']) ? $porOab : $porNumero;

            return Http::response(['count' => count($itens), 'items' => $itens]);
        });
    }

    public function test_oab_agrupa_por_processo_e_envia_so_digitos_e_uf_maiuscula(): void
    {
        $cnjA = $this->cnj('0001111', '20238190068');
        $cnjB = $this->cnj('0002222', '20238190068');
        $this->fakeTribunais([
            $this->comunicacao($cnjA, '2026-09-01'),
            $this->comunicacao($cnjA, '2026-10-05', 'Edital'),
            $this->comunicacao($cnjB, '2026-08-01'),
        ], []);

        $linhas = app(ConsultaProcessual::class)->porOab('12.345', 'rj', Carbon::parse('2026-05-01'), Carbon::parse('2026-11-02'));

        $this->assertCount(2, $linhas);
        $this->assertSame(preg_replace('/\D/', '', $cnjA), $linhas[0]['numero_cnj']);
        $this->assertSame(2, $linhas[0]['comunicacoes']);
        $this->assertSame('2026-10-05', $linhas[0]['ultima_disponibilizacao']);
        $this->assertSame('TJRJ', $linhas[0]['tribunal']);

        Http::assertSent(function (Request $requisicao): bool {
            parse_str((string) parse_url($requisicao->url(), PHP_URL_QUERY), $query);

            return $query['numeroOab'] === '12345' && $query['ufOab'] === 'RJ';
        });
    }

    public function test_numero_traz_comunicacoes_e_a_capa_do_datajud(): void
    {
        config(['services.datajud.chave' => 'chave-de-teste']);
        $cnj = $this->cnj('0003333', '20238190068');
        $this->fakeTribunais([], [$this->comunicacao($cnj, '2026-09-01')], [
            'tribunal' => 'TJRJ',
            'classe' => ['nome' => 'Procedimento Comum'],
            'orgaoJulgador' => ['nome' => '2ª Vara Cível'],
            'dataAjuizamento' => '2023-03-10T00:00:00Z',
        ]);

        $resultado = app(ConsultaProcessual::class)->porNumero($cnj);

        $this->assertSame('2026-09-01', $resultado['resumo']['ultima_disponibilizacao']);
        $this->assertSame('TJRJ', $resultado['capa']['tribunal']);
        $this->assertNull($resultado['erro_capa']);
    }

    public function test_sem_chave_do_datajud_a_consulta_continua_e_mostra_o_erro_da_capa(): void
    {
        config(['services.datajud.chave' => null]);
        $cnj = $this->cnj('0004444', '20238190068');
        $this->fakeTribunais([], [$this->comunicacao($cnj, '2026-09-01')]);

        $resultado = app(ConsultaProcessual::class)->porNumero($cnj);

        $this->assertNotNull($resultado['resumo']);
        $this->assertNull($resultado['capa']);
        $this->assertStringContainsString('DATAJUD_API_KEY', (string) $resultado['erro_capa']);
    }

    public function test_cadastro_abre_preenchido_com_os_dados_da_consulta(): void
    {
        $this->entrarComDoisFatores();
        $cnj = $this->cnj('0007777', '20238190068');

        $this->get(route('processos.create', [
            'numero_cnj' => $cnj,
            'tribunal' => 'TJRJ',
            'orgao_julgador' => '2ª Vara Cível',
            'tipo_acao' => 'Procedimento Comum',
        ]))
            ->assertOk()
            ->assertSee('value="'.NumeroCnj::formatar($cnj).'"', false)
            ->assertSee('value="TJRJ"', false)
            ->assertSee('value="2ª Vara Cível"', false)
            ->assertSee('value="Procedimento Comum"', false);
    }
}
