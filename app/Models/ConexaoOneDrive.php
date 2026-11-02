<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A conta do OneDrive do escritório e a pasta raiz escolhida (D02;
 * especificação 8.2). Uma conexão ativa por instalação.
 */
class ConexaoOneDrive extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'conexoes_onedrive';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'conta_email',
        'conta_nome',
        'drive_id',
        'raiz_item_id',
        'raiz_caminho',
        'modelos_item_id',
        'modelos_caminho',
        'financeiro_item_id',
        'financeiro_caminho',
        'access_token',
        'refresh_token',
        'expira_em',
        'conectado_por',
        'conectado_em',
        'ultimo_erro',
    ];

    /**
     * Os tokens nunca saem do banco em texto aberto nem vão para a auditoria.
     *
     * @var list<string>
     */
    protected $hidden = ['access_token', 'refresh_token'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expira_em' => 'datetime',
            'conectado_em' => 'datetime',
        ];
    }

    public static function atual(): ?self
    {
        return self::query()->latest('id')->first();
    }

    public function pronta(): bool
    {
        return filled($this->refresh_token) && filled($this->drive_id) && filled($this->raiz_item_id);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function conectadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conectado_por');
    }
}
