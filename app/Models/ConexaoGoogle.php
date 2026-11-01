<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Conexão com a conta Google do escritório. Uma só. Tokens criptografados.
 */
class ConexaoGoogle extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'conexoes_google';

    /**
     * @var list<string>
     */
    protected $fillable = ['conta_email', 'refresh_token', 'access_token', 'expira_em', 'pasta_backup_id', 'pasta_backup_nome', 'conectado_por'];

    /**
     * @var list<string>
     */
    protected $hidden = ['refresh_token', 'access_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['refresh_token' => 'encrypted', 'access_token' => 'encrypted', 'expira_em' => 'datetime'];
    }

    public static function atual(): ?self
    {
        return self::query()->orderBy('id')->first();
    }
}
