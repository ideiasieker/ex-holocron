<?php

namespace App\Models\Concerns;

use App\Models\Etiqueta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Etiquetas do registro (evento, tarefa ou processo).
 */
trait TemEtiquetas
{
    /**
     * @return MorphToMany<Etiqueta, $this>
     */
    public function etiquetas(): MorphToMany
    {
        return $this->morphToMany(Etiqueta::class, 'etiquetavel', 'etiquetaveis')->withTimestamps()->orderBy('nome');
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeComEtiqueta(Builder $query, int $etiqueta): void
    {
        $query->whereHas('etiquetas', fn (Builder $etiquetas) => $etiquetas->whereKey($etiqueta));
    }

    /**
     * Registros com pelo menos uma das etiquetas informadas.
     *
     * @param  list<int>  $etiquetas
     */
    public function scopeComQualquerEtiqueta(Builder $query, array $etiquetas): void
    {
        $query->whereHas('etiquetas', fn (Builder $consulta) => $consulta->whereIn('etiquetas.id', $etiquetas));
    }
}
