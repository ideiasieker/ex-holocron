<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Modelo de e-mail criado pelo administrador, disparado automaticamente por data (gatilho).
 */
class DisparoModelo extends Model
{
    use Auditavel, RegistraExclusao;

    public const GATILHO_AUDIENCIA = 'audiencia';

    public const GATILHO_EVENTO = 'evento';

    public const GATILHO_ATENDIMENTO = 'atendimento';

    public const GATILHO_COBRANCA = 'cobranca';

    /**
     * @var array<string, string>
     */
    public const GATILHOS = [
        self::GATILHO_AUDIENCIA => 'Audiência',
        self::GATILHO_EVENTO => 'Evento da agenda',
        self::GATILHO_ATENDIMENTO => 'Atendimento (reunião)',
        self::GATILHO_COBRANCA => 'Cobrança: lançamento em aberto ou atrasado',
    ];

    protected $table = 'disparos_modelos';

    /**
     * @var list<string>
     */
    protected $fillable = ['codigo_publico', 'nome', 'gatilho', 'ativo', 'antecedencia_horas', 'destinatarios', 'assunto', 'corpo'];

    protected static function booted(): void
    {
        static::creating(function (DisparoModelo $modelo): void {
            $modelo->codigo_publico ??= (string) Str::uuid();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'antecedencia_horas' => 'integer',
            'destinatarios' => 'array',
        ];
    }
}
