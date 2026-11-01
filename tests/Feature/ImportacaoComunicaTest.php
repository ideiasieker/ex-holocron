<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Enums\TipoOabMonitorada;
use App\Jobs\ColetarPublicacoes;
use App\Models\OabMonitorada;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportacaoComunicaTest extends TestCase
{
    use RefreshDatabase;

    /** Comunicação fictícia, com a mesma estrutura da API. */
    private function comunicacao(array $extra = []): array
    {
        return [
            'id' => 900001,
            'data_disponibilizacao' => '2026-10-21',
            'siglaTribunal' => 'TJRJ',
            'tipoComunicacao' => 'Intimação',
            'nomeOrgao' => 'Vara Exemplo da Comarca Fictícia',
            'texto' => 'Texto fictício de intimação para testes.',
            'numero_processo' => '00012345620248190001',
            'numeroprocessocommascara' => '0001234-56.2024.8.19.0001',
            'tipoDocumento' => 'Despacho',
            'nomeClasse' => 'Classe Fictícia',
            'codigoClasse' => '7',
            'numeroComunicacao' => 1111,
            'hash' => 'hash-ficticio-1',
            'meiocompleto' => 'Diário de Justiça Eletrônico Nacional',
            'ativo' => true,
            'status' => 'P',
            'motivo_cancelamento' => null,
            'data_cancelamento' => null,
            ...$extra,
        ];
    }

    private function oab(): OabMonitorada
    {
        return OabMonitorada::query()->create([
            'tipo' => TipoOabMonitorada::Sociedade, 'nome' => 'Sociedade de teste', 'oab_numero' => '123456', 'oab_uf' => 'RJ', 'ativo' => true,
        ]);
    }

    public function test_importa_a_comunicacao_com_os_campos_mapeados_e_liga_a_oab(): void
    {
        $oab = $this->oab();

        $publicacao = app(ImportadorComunica::class)->importar($this->comunicacao(), $oab);

        $this->assertSame(FontePublicacao::Djen, $publicacao->fonte);
        $this->assertSame('900001', $publicacao->id_externo);
        $this->assertSame('TJRJ', $publicacao->tribunal);
        $this->assertSame('00012345620248190001', $publicacao->numero_processo_bruto);
        $this->assertSame('2026-10-21', $publicacao->data_disponibilizacao->toDateString());
        $this->assertNull($publicacao->data_publicacao);
        $this->assertSame('hash-ficticio-1', $publicacao->dados_estruturados['hash']);
        $this->assertTrue($publicacao->oabs->contains($oab));
    }

    public function test_nao_duplica_comunicacao_ja_importada(): void
    {
        $oab = $this->oab();
        $importador = app(ImportadorComunica::class);

        $importador->importar($this->comunicacao(), $oab);
        $importador->importar($this->comunicacao(), $oab);

        $this->assertSame(1, Publicacao::query()->count());
    }

    public function test_cancelamento_atualiza_a_publicacao_sem_apagar(): void
    {
        $oab = $this->oab();
        $importador = app(ImportadorComunica::class);
        $importador->importar($this->comunicacao(), $oab);

        $importador->importar($this->comunicacao(['ativo' => false, 'motivo_cancelamento' => 'Erro de envio', 'data_cancelamento' => '2026-10-22']), $oab);

        $publicacao = Publicacao::query()->sole();
        $this->assertFalse($publicacao->dados_estruturados['ativo']);
        $this->assertSame('Erro de envio', $publicacao->dados_estruturados['motivo_cancelamento']);
    }

    public function test_vincula_ao_processo_que_ja_tem_o_mesmo_numero(): void
    {
        $processo = Processo::factory()->create();
        $numero = preg_replace('/\D/', '', (string) $processo->numero_cnj);

        $publicacao = app(ImportadorComunica::class)->importar($this->comunicacao(['numero_processo' => $numero]), $this->oab());

        $this->assertTrue($publicacao->processo->is($processo));
    }

    public function test_job_consulta_as_oabs_ativas_e_importa(): void
    {
        config(['services.comunica.url' => 'https://comunica.teste/api/v1']);
        Http::fake(['comunica.teste/*' => Http::response(['count' => 1, 'items' => [$this->comunicacao()]])]);
        $this->oab();
        OabMonitorada::query()->create(['tipo' => TipoOabMonitorada::Sociedade, 'nome' => 'Desligada', 'oab_numero' => '999', 'oab_uf' => 'SP', 'ativo' => false]);

        (new ColetarPublicacoes)->handle(app(ComunicaPje::class), app(ImportadorComunica::class));

        Http::assertSentCount(1);
        $this->assertSame(1, Publicacao::query()->count());
    }

    public function test_falha_de_uma_oab_nao_impede_as_outras(): void
    {
        config(['services.comunica.url' => 'https://comunica.teste/api/v1']);
        Http::fake(['comunica.teste/*' => function ($requisicao) {
            if (str_contains($requisicao->url(), 'numeroOab=123456')) {
                return Http::response(['erro' => 'x'], 500);
            }

            return Http::response(['count' => 1, 'items' => [$this->comunicacao()]]);
        }]);
        $this->oab();
        OabMonitorada::query()->create(['tipo' => TipoOabMonitorada::Sociedade, 'nome' => 'Outra', 'oab_numero' => '654321', 'oab_uf' => 'SP', 'ativo' => true]);

        (new ColetarPublicacoes)->handle(app(ComunicaPje::class), app(ImportadorComunica::class));

        $this->assertSame(1, Publicacao::query()->count());
    }
}
