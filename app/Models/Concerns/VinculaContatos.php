<?php

namespace App\Models\Concerns;

use App\Enums\AcaoAuditoria;
use App\Enums\PerfilContato;
use App\Enums\Polo;
use App\Models\Contato;
use App\Models\Qualificacao;
use App\Services\Auditoria;
use App\Services\ConflitosDeInteresse;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Contatos de caso ou processo, com a qualificação no vínculo (D-56, D-72,
 * D37). Quem é vinculado como cliente passa a ter o perfil Cliente (D-93).
 *
 * O model define a tabela de vínculo em tabelaDeContatos().
 */
trait VinculaContatos
{
    abstract protected function tabelaDeContatos(): string;

    /**
     * @return BelongsToMany<Contato, $this>
     */
    public function contatos(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, $this->tabelaDeContatos())
            ->withPivot(['id', 'qualificacao_id', 'polo', 'principal'])
            ->withTimestamps();
    }

    /**
     * Contatos vinculados com uma qualificação que representa cliente.
     *
     * @return BelongsToMany<Contato, $this>
     */
    public function clientes(): BelongsToMany
    {
        $clientes = Qualificacao::query()->where('representa_cliente', true)->pluck('id');

        return $this->contatos()->wherePivotIn('qualificacao_id', $clientes->all());
    }

    public function vincularContato(Contato $contato, Qualificacao $qualificacao, ?Polo $polo = null, bool $principal = false): void
    {
        $this->contatos()->attach($contato->id, [
            'qualificacao_id' => $qualificacao->id,
            'polo' => ($polo ?? $qualificacao->polo)?->value,
            'principal' => $principal,
        ]);

        if ($qualificacao->representa_cliente && $contato->perfil !== PerfilContato::Cliente) {
            $contato->update(['perfil' => PerfilContato::Cliente]);
        }

        app(Auditoria::class)->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: $this->getTable(),
            entidadeId: $this->getKey(),
            entidadeCodigoPublico: $this->codigo_publico ?? null,
            dadosDepois: [
                'contato_vinculado' => $contato->id,
                'qualificacao' => $qualificacao->nome,
            ],
        );

        // Cliente aqui e parte contrária em outro lugar, ou o contrário: alerta, sem bloquear (D-17a).
        app(ConflitosDeInteresse::class)->verificarVinculo($this, $contato, $qualificacao, $polo);
    }
}
