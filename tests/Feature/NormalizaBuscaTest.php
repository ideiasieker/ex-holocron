<?php

namespace Tests\Feature;

use App\Models\Concerns\NormalizaBusca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NormalizaBuscaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pessoas_teste', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
            $table->string('nome_busca')->index();
            $table->string('apelido')->nullable();
            $table->string('apelido_busca')->nullable()->index();
            $table->timestamps();
        });
    }

    public function test_grava_versao_normalizada_ao_criar_e_ao_alterar(): void
    {
        $pessoa = PessoaTeste::create(['nome' => 'Tomás  Ieker', 'apelido' => null]);

        $this->assertSame('tomas ieker', $pessoa->fresh()->nome_busca);
        $this->assertNull($pessoa->fresh()->apelido_busca);

        $pessoa->update(['nome' => 'Tomás Ieker Costa', 'apelido' => 'Tomé']);

        $this->assertSame('tomas ieker costa', $pessoa->fresh()->nome_busca);
        $this->assertSame('tome', $pessoa->fresh()->apelido_busca);
    }

    public function test_pesquisa_ignora_acentos_maiusculas_e_espacos(): void
    {
        $joao = PessoaTeste::create(['nome' => 'João da Conceição']);
        PessoaTeste::create(['nome' => 'Maria Souza', 'apelido' => 'Mariazinha']);

        $this->assertSame([$joao->id], PessoaTeste::pesquisar('CONCEICAO')->pluck('id')->all());
        $this->assertSame([$joao->id], PessoaTeste::pesquisar('  joão   da ')->pluck('id')->all());
        $this->assertCount(1, PessoaTeste::pesquisar('mariazinha')->get());
        $this->assertCount(2, PessoaTeste::pesquisar('')->get());
    }

    public function test_curingas_do_sql_no_termo_sao_tratados_como_texto(): void
    {
        PessoaTeste::create(['nome' => 'Ana']);
        PessoaTeste::create(['nome' => 'Desconto 100% garantido']);

        $this->assertCount(0, PessoaTeste::pesquisar('_')->get());
        $this->assertCount(1, PessoaTeste::pesquisar('100%')->get());
    }
}

class PessoaTeste extends Model
{
    use NormalizaBusca;

    protected $table = 'pessoas_teste';

    protected $fillable = ['nome', 'apelido'];

    public function camposPesquisaveis(): array
    {
        return ['nome', 'apelido'];
    }
}
