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
     * @var list<array{nome: string, polo: ?Polo, representa_cliente: bool, parte_contraria?: bool}>
     */
    private const INICIAIS = [
        ['nome' => 'Cliente', 'polo' => null, 'representa_cliente' => true, 'parte_contraria' => false],

        // Polo ativo.
        ['nome' => 'Autor', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Requerente', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Exequente', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Reclamante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Impetrante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Embargante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Apelante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Agravante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Recorrente', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Querelante', 'polo' => Polo::Ativo, 'representa_cliente' => false],
        ['nome' => 'Notificante', 'polo' => Polo::Ativo, 'representa_cliente' => false],

        // Polo passivo.
        ['nome' => 'Réu', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Requerido', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Executado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Reclamado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Impetrado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Autoridade coatora', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Embargado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Apelado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Agravado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Recorrido', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Querelado', 'polo' => Polo::Passivo, 'representa_cliente' => false],
        ['nome' => 'Notificado', 'polo' => Polo::Passivo, 'representa_cliente' => false],

        // Sem polo definido: conta sempre como parte contrária.
        ['nome' => 'Parte contrária', 'polo' => null, 'representa_cliente' => false, 'parte_contraria' => true],

        // Outros envolvidos.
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
