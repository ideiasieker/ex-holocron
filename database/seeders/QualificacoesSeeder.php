<?php

namespace Database\Seeders;

use App\Enums\Polo;
use App\Models\Qualificacao;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Seeder;

/**
 * Lista inicial de qualificações (D-61). O administrador edita depois.
 * Idempotente: só cria as que faltam, pelo nome.
 *
 * "Cliente" marca quem o escritório representa; o polo do cliente é
 * escolhido em cada processo ou caso. Os demais são os termos usados pelos
 * tribunais, cada um com o seu polo. Parte contrária é quem está no polo
 * oposto ao do cliente (D-17, D-17a; decisão do administrador em 30/10/2026).
 */
class QualificacoesSeeder extends Seeder
{
    /**
     * @var list<array{nome: string, representa_cliente: bool, parte_contraria?: bool}>
     */
    private const INICIAIS = [
        ['nome' => 'Cliente', 'representa_cliente' => true, 'parte_contraria' => false],
        ['nome' => 'Outros envolvidos', 'representa_cliente' => false, 'parte_contraria' => false],

        // Polo ativo.
        ['nome' => 'Autor', 'representa_cliente' => false],
        ['nome' => 'Requerente', 'representa_cliente' => false],
        ['nome' => 'Exequente', 'representa_cliente' => false],
        ['nome' => 'Reclamante', 'representa_cliente' => false],
        ['nome' => 'Impetrante', 'representa_cliente' => false],
        ['nome' => 'Embargante', 'representa_cliente' => false],
        ['nome' => 'Apelante', 'representa_cliente' => false],
        ['nome' => 'Agravante', 'representa_cliente' => false],
        ['nome' => 'Recorrente', 'representa_cliente' => false],
        ['nome' => 'Querelante', 'representa_cliente' => false],
        ['nome' => 'Notificante', 'representa_cliente' => false],

        // Polo passivo.
        ['nome' => 'Réu', 'representa_cliente' => false],
        ['nome' => 'Requerido', 'representa_cliente' => false],
        ['nome' => 'Executado', 'representa_cliente' => false],
        ['nome' => 'Reclamado', 'representa_cliente' => false],
        ['nome' => 'Impetrado', 'representa_cliente' => false],
        ['nome' => 'Autoridade coatora', 'representa_cliente' => false],
        ['nome' => 'Embargado', 'representa_cliente' => false],
        ['nome' => 'Apelado', 'representa_cliente' => false],
        ['nome' => 'Agravado', 'representa_cliente' => false],
        ['nome' => 'Recorrido', 'representa_cliente' => false],
        ['nome' => 'Querelado', 'representa_cliente' => false],
        ['nome' => 'Notificado', 'representa_cliente' => false],

        // Sem polo definido: conta sempre como parte contrária.
        ['nome' => 'Parte contrária', 'representa_cliente' => false, 'parte_contraria' => true],

        // Outros envolvidos.
        ['nome' => 'Terceiro interessado', 'representa_cliente' => false],
        ['nome' => 'Representante legal', 'representa_cliente' => false],
        ['nome' => 'Testemunha', 'representa_cliente' => false],
        ['nome' => 'Perito', 'representa_cliente' => false],
        ['nome' => 'Assistente técnico', 'representa_cliente' => false],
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
