<?php

namespace App\Models;

use App\Enums\Polo;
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

    protected $table = 'qualificacoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'polo', 'representa_cliente', 'parte_contraria', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'polo' => Polo::class,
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
