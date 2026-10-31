<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de horas (especificação 7.5; núcleo D-14). Lançar e parar o
 * cronômetro sempre pelo serviço App\Services\Cronometro.
 */
class Timesheet extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'usuario_id',
        'tarefa_id',
        'processo_id',
        'caso_id',
        'atividade',
        'iniciado_em',
        'encerrado_em',
        'minutos',
        'cronometro_de',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'iniciado_em' => 'datetime',
            'encerrado_em' => 'datetime',
            'minutos' => 'integer',
        ];
    }

    public function estaCorrendo(): bool
    {
        return $this->encerrado_em === null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * @return BelongsTo<Tarefa, $this>
     */
    public function tarefa(): BelongsTo
    {
        return $this->belongsTo(Tarefa::class);
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Caso, $this>
     */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class);
    }
}
