<?php

namespace App\Models;

use App\Enums\AcaoAuditoria;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Registro de auditoria (D14), gravado no banco remoto pela fila.
 * Imutável: só aceita inclusão.
 */
class LogAuditoria extends Model
{
    protected $connection = 'auditoria';

    protected $table = 'logs_auditoria';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ambiente',
        'usuario_id',
        'email_informado',
        'acao',
        'entidade',
        'entidade_id',
        'entidade_codigo_publico',
        'dados_antes',
        'dados_depois',
        'ip',
        'criado_em',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acao' => AcaoAuditoria::class,
            'dados_antes' => 'array',
            'dados_depois' => 'array',
            'criado_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Registro de auditoria não pode ser alterado.'));
        static::deleting(fn (): never => throw new LogicException('Registro de auditoria não pode ser excluído.'));
    }
}
