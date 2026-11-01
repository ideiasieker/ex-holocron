<?php

namespace App\Models;

use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Palavra de segurança dos contratos. Cada palavra é usada uma única vez.
 */
class PalavraSeguranca extends Model
{
    use RegistraExclusao;

    protected $table = 'palavras_seguranca';

    /**
     * @var list<string>
     */
    protected $fillable = ['palavra', 'categoria', 'lote', 'usada_para_tipo', 'usada_para_id', 'usada_em'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['usada_em' => 'datetime', 'lote' => 'integer'];
    }

    public function estaDisponivel(): bool
    {
        return $this->usada_em === null;
    }
}
