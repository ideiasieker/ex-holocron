<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuração do WhatsApp Business (modo coexistência). Há um único registro: o atual.
 */
class WhatsappConfiguracao extends Model
{
    protected $table = 'whatsapp_configuracoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['numero_exibicao', 'phone_number_id', 'waba_id', 'access_token', 'app_secret', 'verify_token', 'modo'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
        ];
    }

    public static function atual(): self
    {
        return static::query()->firstOrCreate(['id' => 1], ['modo' => 'coexistencia']);
    }
}
