<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Qualificacao;
use App\Models\Tratamento;
use Illuminate\Database\Eloquent\Model;

/**
 * Listas editáveis pelo administrador em Configurações (D38, D41): áreas,
 * tratamentos e qualificações.
 */
class ListasAuxiliares
{
    /**
     * @var array<string, array{model: class-string<Model>, rotulo: string, singular: string}>
     */
    private const LISTAS = [
        'areas' => ['model' => Area::class, 'rotulo' => 'Áreas', 'singular' => 'área'],
        'tratamentos' => ['model' => Tratamento::class, 'rotulo' => 'Tratamentos', 'singular' => 'tratamento'],
        'qualificacoes' => ['model' => Qualificacao::class, 'rotulo' => 'Qualificações', 'singular' => 'qualificação'],
    ];

    /**
     * @return array<string, array{model: class-string<Model>, rotulo: string, singular: string}>
     */
    public static function todas(): array
    {
        return self::LISTAS;
    }

    /**
     * @return array{model: class-string<Model>, rotulo: string, singular: string}|null
     */
    public static function buscar(string $lista): ?array
    {
        return self::LISTAS[$lista] ?? null;
    }
}
