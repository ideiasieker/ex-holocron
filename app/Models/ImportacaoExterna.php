<?php

namespace App\Models;

use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * De-para entre o código de um registro no sistema antigo (Astrea) e o
 * registro criado no Holocron.
 */
class ImportacaoExterna extends Model
{
    use RegistraExclusao;

    protected $table = 'importacoes_externas';

    /**
     * @var list<string>
     */
    protected $fillable = ['origem', 'entidade', 'codigo_externo', 'referencia_type', 'referencia_id', 'dados'];

    protected function casts(): array
    {
        return ['dados' => 'array'];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function revisao(): HasOne
    {
        return $this->hasOne(RevisaoImportacao::class, 'importacao_externa_id');
    }

    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }
}
