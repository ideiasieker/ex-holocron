<?php

namespace App\Models;

use App\Enums\DirecaoEmail;
use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * E-mail recebido (IMAP) ou enviado pelo sistema (D28). Agrupado por
 * conversa (Message-ID e In-Reply-To). Lixeira é a exclusão lógica.
 * Cada usuário vê só os próprios; o administrador vê todos, com registro
 * de cada acesso a e-mail alheio (D26).
 */
class EmailSincronizado extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao, TemCodigoPublico;

    protected $table = 'emails_sincronizados';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'caixa_id', 'endereco_id', 'usuario_id', 'direcao', 'message_id', 'in_reply_to', 'conversa',
        'assunto', 'remetente', 'destinatarios', 'copias', 'copias_ocultas', 'corpo_texto', 'corpo_html', 'anexos',
        'data_email', 'lido_em', 'processo_id', 'processo_sugerido_id',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'direcao' => DirecaoEmail::class,
            'destinatarios' => 'array',
            'copias' => 'array',
            'copias_ocultas' => 'array',
            'anexos' => 'array',
            'data_email' => 'datetime',
            'lido_em' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['assunto'];
    }

    /**
     * Conversa: a de quem ele responde, ou a própria mensagem (D28).
     */
    protected static function booted(): void
    {
        static::creating(function (EmailSincronizado $email): void {
            if (blank($email->conversa)) {
                $raiz = $email->in_reply_to
                    ? self::query()->where('caixa_id', $email->caixa_id)->where('message_id', $email->in_reply_to)->value('conversa')
                    : null;

                $email->conversa = $raiz ?? hash('sha256', $email->in_reply_to ?: $email->message_id);
            }
        });
    }

    public function eDoUsuario(User $usuario): bool
    {
        return $this->usuario_id === $usuario->id;
    }

    /**
     * Eixo registro (D26, núcleo D-32): o dono vê; o administrador vê todos.
     */
    public function visivelPara(User $usuario): bool
    {
        return $this->eDoUsuario($usuario) || $usuario->perfil === Perfil::Administrador;
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processoSugerido(): BelongsTo
    {
        return $this->belongsTo(Processo::class, 'processo_sugerido_id');
    }
}
