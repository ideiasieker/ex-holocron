<?php

namespace Database\Factories;

use App\Enums\ModalidadeAudiencia;
use App\Enums\SituacaoAudiencia;
use App\Enums\TipoAudiencia;
use App\Models\Audiencia;
use App\Models\Processo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Audiencia>
 */
class AudienciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'processo_id' => Processo::factory(),
            'tipo' => TipoAudiencia::Conciliacao,
            'data_hora' => now()->addDays(20)->setTime(14, 0),
            'modalidade' => ModalidadeAudiencia::Presencial,
            'local' => 'Sala 3, Fórum Central',
            'situacao' => SituacaoAudiencia::Designada,
        ];
    }
}
