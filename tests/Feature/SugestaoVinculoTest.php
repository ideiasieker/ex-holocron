<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\TipoVinculoProcesso;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\SugestaoIa;
use App\Services\Sugestoes;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SugestaoVinculoTest extends TestCase
{
    use RefreshDatabase;

    private function cnj(string $sequencial, string $resto): string
    {
        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    private function dadosDataJud(string $cnj): array
    {
        return [
            'numero_cnj' => $cnj,
            'tribunal' => 'TJRJ',
            'instancia' => '2grau',
            'orgao_julgador' => '1ª Câmara Cível',
            'classe' => 'Agravo de Instrumento',
            'data_ajuizamento' => '2026-01-10T10:00:00Z',
        ];
    }

    public function test_aceitar_sugestao_cria_o_recurso_com_os_dados_e_o_vinculo(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $principal = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Privado]);
        $cnjRecurso = $this->cnj('0005678', '20248190068');

        $sugestao = app(Sugestoes::class)->registrarVinculo($principal, $this->dadosDataJud($cnjRecurso), TipoVinculoProcesso::Recurso, 'Possível recurso de '.$principal->id);

        $this->assertSame('pendente', $sugestao->situacao->value);
        $this->assertNull(Processo::query()->where('numero_cnj', $cnjRecurso)->first(), 'Nada é criado antes da confirmação.');

        app(Sugestoes::class)->aceitar($sugestao->fresh(), $usuario);

        $recurso = Processo::query()->where('numero_cnj', $cnjRecurso)->firstOrFail();
        $this->assertSame('TJRJ', $recurso->tribunal);
        $this->assertSame('Agravo de Instrumento', $recurso->tipo_acao);
        $this->assertSame(NivelAcesso::Privado, $recurso->nivel_acesso);

        $vinculo = ProcessoVinculo::query()->where('processo_principal_id', $principal->id)->where('processo_id', $recurso->id)->firstOrFail();
        $this->assertSame(TipoVinculoProcesso::Recurso, $vinculo->tipo);
        $this->assertSame('aceita', $sugestao->fresh()->situacao->value);
    }

    public function test_aceitar_recusa_cnj_invalido(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $principal = Processo::factory()->create();

        $invalida = app(Sugestoes::class)->registrarVinculo($principal, ['numero_cnj' => '123'], TipoVinculoProcesso::Recurso, 'Inválida');
        $this->expectException(LogicException::class);
        app(Sugestoes::class)->aceitar($invalida, $usuario);
    }

    public function test_rejeitar_nao_cria_processo(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $principal = Processo::factory()->create();
        $cnj = $this->cnj('0007777', '20248190068');

        $sugestao = app(Sugestoes::class)->registrarVinculo($principal, $this->dadosDataJud($cnj), TipoVinculoProcesso::Recurso, 'Possível recurso');
        app(Sugestoes::class)->rejeitar($sugestao, $usuario, 'Não é recurso deste processo');

        $this->assertNull(Processo::query()->where('numero_cnj', $cnj)->first());
        $this->assertSame(0, ProcessoVinculo::query()->count());
        $this->assertSame('rejeitada', SugestaoIa::query()->firstOrFail()->situacao->value);
    }
}
