<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\QualificacaoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Qualificação do contato no vínculo com caso ou processo (D-61, D37).
 * "representa_cliente" marca as qualificações que tornam o contato Cliente.
 */
class Qualificacao extends Model
{
    /** @use HasFactory<QualificacaoFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    /**
     * Qualificações do lado passivo (réu, requerido, executado…). As demais são do lado ativo (autor, requerente…).
     * O processo não guarda polo: o lado vem daqui, pela qualificação que o cliente tem no processo.
     *
     * @var list<string>
     */
    public const NOMES_PASSIVOS = [
        'Réu', 'Requerido', 'Executado', 'Reclamado', 'Impetrado', 'Autoridade coatora', 'Embargado',
        'Apelado', 'Agravado', 'Recorrido', 'Querelado',
    ];

    public function ehPassiva(): bool
    {
        return in_array(mb_strtolower((string) $this->nome), array_map(mb_strtolower(...), self::NOMES_PASSIVOS), true);
    }

    protected $table = 'qualificacoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'representa_cliente', 'parte_contraria', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'representa_cliente' => 'boolean',
            'parte_contraria' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }
}
