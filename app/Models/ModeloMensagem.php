<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de mensagem com texto formatado: disparos e respostas padrão do escritório.
 */
class ModeloMensagem extends Model
{
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    protected $table = 'modelos_mensagem';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'assunto', 'corpo', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome', 'assunto'];
    }
}
