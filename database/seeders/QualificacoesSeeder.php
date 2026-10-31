<?php

namespace Database\Seeders;

use App\Enums\Polo;
use App\Models\Qualificacao;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Seeder;

/**
 * Lista inicial de qualificações (D-61). O administrador edita depois.
 * Idempotente: só cria as que faltam, pelo nome.
 */
class QualificacoesSeeder extends Seeder
{
    /**
     * @var list<array{nome: string, polo: ?Polo, representa_cliente: bool, parte_contraria?: bool}>
     */
    private const INICIAIS = [
        ['nome' => 'Cliente', 'polo' => null, 'representa_cliente' => true, 'parte_contraria' => false],
        ['nome' => 'Parte contrária', 'polo' => null, 'representa_cliente' => false, 'parte_contraria' => true],
        ['nome' => 'Terceiro interessado', 'polo' => Polo::Terceiro, 'representa_cliente' => false],
        ['nome' => 'Representante legal', 'polo' => null, 'representa_cliente' => false],
        ['nome' => 'Testemunha', 'polo' => null, 'representa_cliente' => false],
        ['nome' => 'Perito', 'polo' => null, 'representa_cliente' => false],
        ['nome' => 'Assistente técnico', 'polo' => null, 'representa_cliente' => false],
    ];

    public function run(): void
    {
        foreach (self::INICIAIS as $qualificacao) {
            Qualificacao::withTrashed()->firstOrCreate(
                ['nome_busca' => NormalizadorBusca::normalizar($qualificacao['nome'])],
                $qualificacao,
            );
        }
    }
}
