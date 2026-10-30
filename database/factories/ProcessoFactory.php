<?php

namespace Database\Factories;

use App\Enums\InstanciaProcesso;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Processo;
use App\Support\NumeroCnj;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Processos fictícios com número CNJ válido, gerado na hora.
 *
 * @extends Factory<Processo>
 */
class ProcessoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => TipoProcesso::Judicial,
            'numero_cnj' => self::numeroCnjValido(),
            'tribunal' => 'TJRJ',
            'instancia' => InstanciaProcesso::PrimeiroGrau,
            'area_id' => Area::factory(),
            'tipo_acao' => 'Ação de cobrança',
        ];
    }

    public function extrajudicial(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo' => TipoProcesso::Extrajudicial,
            'numero_cnj' => null,
            'tribunal' => null,
            'instancia' => null,
        ]);
    }

    /**
     * Número CNJ aleatório com dígitos verificadores corretos (Justiça
     * Estadual do RJ, ano corrente).
     */
    public static function numeroCnjValido(): string
    {
        $sequencial = str_pad((string) random_int(1, 9_999_999), 7, '0', STR_PAD_LEFT);
        $restante = now()->format('Y').'8'.'19'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        $semDigito = $sequencial.'00'.$restante;

        return $sequencial.NumeroCnj::digitoVerificador($semDigito).$restante;
    }
}
