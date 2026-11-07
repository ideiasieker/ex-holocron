<?php

namespace App\Models;

use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Uma consulta processual feita pela tela de consulta: os tipos marcados, os parâmetros e o andamento
 * de cada número. Não grava processos: o cadastro continua sendo ação da pessoa.
 *
 * @property array<int, string> $tipos
 * @property array<string, mixed> $parametros
 * @property array<string, array<string, mixed>> $itens
 */
class ConsultaProcessualRegistro extends Model
{
    use SoftDeletes, TemCodigoPublico;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'tipos',
        'parametros',
        'status',
        'itens',
        'concluida_em',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipos' => 'array',
            'parametros' => 'array',
            'itens' => 'array',
            'concluida_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
