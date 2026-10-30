<?php

namespace App\Models\Concerns;

use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Builder;

/**
 * Grava a versão normalizada dos campos pesquisáveis ao salvar.
 *
 * O model declara os campos em camposPesquisaveis(). Para cada campo X, a
 * tabela tem a coluna X_busca, indexada, que recebe o texto normalizado.
 */
trait NormalizaBusca
{
    /**
     * Campos pesquisáveis do model. Cada um tem a coluna "<campo>_busca".
     *
     * @return list<string>
     */
    abstract public function camposPesquisaveis(): array;

    public static function bootNormalizaBusca(): void
    {
        static::saving(function (self $model): void {
            foreach ($model->camposPesquisaveis() as $campo) {
                $model->{$campo.'_busca'} = NormalizadorBusca::normalizar($model->{$campo});
            }
        });
    }

    /**
     * Filtra registros cujo campo pesquisável contém o termo, ignorando
     * acentos, maiúsculas e espaços repetidos.
     *
     * @param  Builder<static>  $query
     */
    public function scopePesquisar(Builder $query, ?string $termo): void
    {
        $termoNormalizado = NormalizadorBusca::normalizar($termo);

        if (blank($termoNormalizado)) {
            return;
        }

        // "!" como caractere de escape declarado: funciona igual no MySQL e no SQLite.
        $padrao = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $termoNormalizado).'%';
        $gramatica = $query->getQuery()->getGrammar();

        $query->where(function (Builder $consulta) use ($padrao, $gramatica): void {
            foreach ($this->camposPesquisaveis() as $campo) {
                $consulta->orWhereRaw($gramatica->wrap($campo.'_busca')." like ? escape '!'", [$padrao]);
            }
        });
    }
}
