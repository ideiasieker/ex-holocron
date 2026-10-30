<?php

namespace App\Models;

use App\Enums\AbrangenciaFeriado;
use App\Enums\TipoDiaSemExpediente;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\FeriadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Dia sem expediente forense: feriado, suspensão por portaria ou recesso
 * (modelo de dados 1.0, seção 3.5).
 */
class Feriado extends Model
{
    /** @use HasFactory<FeriadoFactory> */
    use Auditavel, HasFactory, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['data', 'tipo', 'abrangencia', 'uf', 'municipio', 'tribunal', 'descricao', 'ato_normativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date',
            'tipo' => TipoDiaSemExpediente::class,
            'abrangencia' => AbrangenciaFeriado::class,
        ];
    }
}
