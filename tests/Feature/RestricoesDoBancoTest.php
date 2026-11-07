<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\TipoLancamento;
use App\Exceptions\NumeroCnjInvalidoException;
use App\Exceptions\RateioInvalidoException;
use App\Models\Lancamento;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\User;
use App\Services\RegrasRateio;
use Database\Factories\ProcessoFactory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Aceite da tarefa E8: restrições do banco e convenções do CLAUDE.md.
 */
class RestricoesDoBancoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tabelas sem os campos de exclusão, de propósito: do framework, de
     * vínculo (pivô) e registros imutáveis (ver docs/divergencias-fase-2.md).
     */
    private const SEM_CAMPOS_DE_EXCLUSAO = [
        // Framework
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations',
        'notifications', 'password_reset_tokens', 'sessions',
        // Vínculos (pivôs)
        'atendimento_contato', 'atendimento_usuario', 'audiencia_usuario', 'caixa_usuario',
        'cofre_totp_conta_usuario', 'prazo_responsaveis',
        'caso_contato', 'caso_usuario', 'equipe_usuario', 'mensagem_destinatario',
        'contato_empresa', 'processo_contato', 'processo_favorito', 'processo_importante', 'processo_usuario', 'tarefa_usuario',
        'regras_rateio_itens', 'oab_monitorada_usuario', 'publicacao_oab', 'evento_usuario', 'etiquetaveis', 'contrato_processo', 'contrato_caso',
        // Registros imutáveis
        'lancamento_rateio', 'prazo_historico', 'registros_acesso', 'workflow_execucoes',
        // Contadores
        'sequencias_pasta',
    ];

    public function test_numero_cnj_e_unico_e_validado(): void
    {
        $numero = ProcessoFactory::numeroCnjValido();
        Processo::factory()->create(['numero_cnj' => $numero]);

        try {
            Processo::factory()->create(['numero_cnj' => '1234567-00.2026.8.19.0001']);
            $this->fail('CNJ com dígito verificador errado foi aceito.');
        } catch (NumeroCnjInvalidoException) {
        }

        $this->expectException(QueryException::class);

        Processo::factory()->create(['numero_cnj' => $numero]);
    }

    public function test_idempotency_key_e_unica(): void
    {
        Lancamento::factory()->create(['idempotency_key' => 'pagamento-1', 'tipo' => TipoLancamento::Receita]);

        $this->expectException(QueryException::class);

        Lancamento::factory()->create(['idempotency_key' => 'pagamento-1']);
    }

    public function test_soma_do_rateio_e_100(): void
    {
        $administrador = User::factory()->administrador()->create();

        $this->expectException(RateioInvalidoException::class);

        app(RegrasRateio::class)->criar(
            ['nome' => 'Regra', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [['beneficiario_tipo' => 'usuario', 'beneficiario_id' => $administrador->id, 'percentual' => 99]],
            $administrador,
        );
    }

    public function test_prazo_exige_responsavel(): void
    {
        $this->expectException(QueryException::class);

        Prazo::factory()->create(['responsavel_id' => null]);
    }

    public function test_usuario_precisa_de_perfil(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Escolha o perfil');

        User::query()->create(['name' => 'Sem perfil', 'email' => 'sem.perfil@holocron.test', 'password' => 'Senha#2026']);
    }

    public function test_toda_coluna_de_busca_tem_indice(): void
    {
        $semIndice = [];

        foreach ($this->tabelas() as $tabela) {
            $indexadas = collect(Schema::getIndexes($tabela))
                ->flatMap(fn (array $indice): array => count($indice['columns']) === 1 ? $indice['columns'] : [])
                ->all();

            foreach (Schema::getColumnListing($tabela) as $coluna) {
                if (str_ends_with($coluna, '_busca') && ! in_array($coluna, $indexadas, true)) {
                    $semIndice[] = "{$tabela}.{$coluna}";
                }
            }
        }

        $this->assertSame([], $semIndice);
    }

    public function test_tabelas_seguem_a_convencao_de_campos_de_exclusao(): void
    {
        $fora = [];

        foreach ($this->tabelas() as $tabela) {
            if (in_array($tabela, self::SEM_CAMPOS_DE_EXCLUSAO, true)) {
                continue;
            }

            foreach (['id', 'created_at', 'updated_at', 'deleted_at', 'excluido_por', 'excluido_em', 'motivo_exclusao'] as $coluna) {
                if (! Schema::hasColumn($tabela, $coluna)) {
                    $fora[] = "{$tabela}.{$coluna}";
                }
            }
        }

        $this->assertSame([], $fora);
    }

    public function test_seed_completo_roda_sem_erro(): void
    {
        config(['auth.senha_administrador_inicial' => 'Inicial#2026']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->count());
    }

    /**
     * @return list<string>
     */
    private function tabelas(): array
    {
        return collect(Schema::getTables())
            ->pluck('name')
            ->reject(fn (string $tabela): bool => str_starts_with($tabela, 'sqlite_'))
            ->values()
            ->all();
    }
}
