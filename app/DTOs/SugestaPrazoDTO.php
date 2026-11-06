<?php

namespace App\DTOs;

use Carbon\Carbon;

class SugestaPrazoDTO
{
    public function __construct(
        public Carbon $data_inicio,
        public int $dias,
        public string $tipo_contagem,
        public Carbon $data_fim,
        public string $motivo_calculo,
        public float $confianca = 1.0,
        public array $detalhes_feriados = [],
    ) {}

    public function toArray(): array
    {
        return [
            'data_inicio' => $this->data_inicio->format('Y-m-d'),
            'dias' => $this->dias,
            'tipo_contagem' => $this->tipo_contagem,
            'data_fim' => $this->data_fim->format('Y-m-d'),
            'motivo_calculo' => $this->motivo_calculo,
            'confianca' => $this->confianca,
            'detalhes_feriados' => $this->detalhes_feriados,
        ];
    }
}
