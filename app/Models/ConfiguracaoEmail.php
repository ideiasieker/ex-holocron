<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuração do e-mail transacional (uma linha). Os campos correspondem às variáveis MAIL_* do ambiente.
 */
class ConfiguracaoEmail extends Model
{
    protected $table = 'configuracoes_email';

    /**
     * @var list<string>
     */
    protected $fillable = ['servidor', 'porta', 'criptografia', 'usuario', 'senha', 'remetente_endereco', 'remetente_nome', 'ativo'];

    /**
     * @var list<string>
     */
    protected $hidden = ['senha'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['senha' => 'encrypted', 'ativo' => 'boolean'];
    }

    public static function atual(): ?self
    {
        return self::query()->orderBy('id')->first();
    }
}
