<?php

namespace App\Models;

use App\Enums\SituacaoPrazo;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Estado do prazo, lista editável em Configurações (núcleo D-84, D43).
 * Os estados do sistema têm "codigo" (aberto, cumprido, perdido, suspenso,
 * cancelado): podem ser renomeados, mas não excluídos nem desativados.
 */
class EstadoPrazo extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    protected $table = 'estados_prazo';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'codigo' => SituacaoPrazo::class,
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

    public function eDoSistema(): bool
    {
        return $this->codigo !== null;
    }

    public static function doSistema(SituacaoPrazo $situacao): self
    {
        return self::query()->where('codigo', $situacao->value)->firstOrFail();
    }
}
