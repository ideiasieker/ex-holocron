<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Caixa;
use App\Models\CategoriaLancamento;
use App\Models\EstadoPrazo;
use App\Models\Etiqueta;
use App\Models\FormaPagamento;
use App\Models\MeioPagamento;
use App\Models\Qualificacao;
use App\Models\TipoEmail;
use App\Models\TipoEndereco;
use App\Models\TipoTelefone;
use App\Models\Tratamento;
use Illuminate\Database\Eloquent\Model;

/**
 * Listas editáveis pelo administrador em Configurações (D38, D41, D43):
 * áreas, tratamentos, qualificações e estados do prazo.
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
        'estados-prazo' => ['model' => EstadoPrazo::class, 'rotulo' => 'Estados do prazo', 'singular' => 'estado do prazo'],
        'etiquetas' => ['model' => Etiqueta::class, 'rotulo' => 'Etiquetas', 'singular' => 'etiqueta'],
        'caixas' => ['model' => Caixa::class, 'rotulo' => 'Caixas', 'singular' => 'caixa'],
        'categorias-lancamento' => ['model' => CategoriaLancamento::class, 'rotulo' => 'Categorias de lançamento', 'singular' => 'categoria'],
        'tipos-telefone' => ['model' => TipoTelefone::class, 'rotulo' => 'Tipos de telefone', 'singular' => 'tipo de telefone'],
        'meios-pagamento' => ['model' => MeioPagamento::class, 'rotulo' => 'Meios de pagamento', 'singular' => 'meio de pagamento'],
        'formas-pagamento' => ['model' => FormaPagamento::class, 'rotulo' => 'Formas de pagamento', 'singular' => 'forma de pagamento'],
        'tipos-email' => ['model' => TipoEmail::class, 'rotulo' => 'Tipos de e-mail', 'singular' => 'tipo de e-mail'],
        'tipos-endereco' => ['model' => TipoEndereco::class, 'rotulo' => 'Tipos de endereço', 'singular' => 'tipo de endereço'],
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

    /**
     * Listas que ficam em Configurações › Financeiro (caixas tem tela própria ali).
     */
    public const NO_FINANCEIRO = ['caixas', 'categorias-lancamento', 'meios-pagamento', 'formas-pagamento'];

    /**
     * Listas que aparecem na tela de Configurações › Listas do sistema.
     *
     * @return array<string, array{model: class-string<Model>, rotulo: string, singular: string}>
     */
    public static function paraTelaListas(): array
    {
        return array_diff_key(self::LISTAS, array_flip(self::NO_FINANCEIRO));
    }
}
