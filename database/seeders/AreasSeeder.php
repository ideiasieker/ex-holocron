<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Seeder;

/**
 * Lista inicial de áreas do direito. O administrador edita depois (D38).
 * Idempotente: só cria as que faltam, pelo nome.
 */
class AreasSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const INICIAIS = [
        'Cível',
        'Trabalhista',
        'Criminal',
        'Eleitoral',
        'Família e Sucessões',
        'Previdenciário',
        'Tributário',
        'Empresarial',
        'Consumidor',
        'Administrativo',
    ];

    public function run(): void
    {
        foreach (self::INICIAIS as $nome) {
            Area::withTrashed()->firstOrCreate(
                ['nome_busca' => NormalizadorBusca::normalizar($nome)],
                ['nome' => $nome],
            );
        }
    }
}
