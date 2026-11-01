<?php

namespace App\Models;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\Perfil;
use App\Enums\TipoEtiqueta;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Etiqueta: marcador livre de eventos, tarefas e processos (decisão do
 * administrador em 31/10/2026). Tem tipo (área, pasta, pessoa, equipe) e
 * "Mostrar em", como no Astrea. Criada no próprio formulário ou em
 * Configurações › Listas.
 */
class Etiqueta extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'cor', 'tipo', 'mostrar_em', 'ativo', 'criado_por'];

    public const COR_PADRAO = '#8A8444';

    /** Etiqueta automática das tarefas designadas. Só administrador ou advogado principal a remove. */
    public const NOME_RECEBIDA = 'Recebida';

    public const COR_RECEBIDA = '#000000';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'tipo' => TipoEtiqueta::class, 'mostrar_em' => 'array'];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }

    /**
     * Ids das etiquetas escolhidas mais as novas, digitadas separadas por vírgula.
     * Etiqueta excluída não volta por aqui: restaurar é do administrador.
     *
     * @param  list<int|string>  $escolhidas
     * @return list<int>
     */
    public static function idsDe(array $escolhidas, ?string $novas, User $autor): array
    {
        $ids = collect($escolhidas)->filter(fn ($id): bool => is_numeric($id))->map(fn ($id): int => (int) $id);

        $nomes = collect(explode(',', (string) $novas))->map(fn (string $nome): string => trim($nome))->filter()->unique(fn (string $nome) => NormalizadorBusca::normalizar($nome));

        foreach ($nomes as $nome) {
            $etiqueta = self::withTrashed()->firstOrCreate(
                ['nome_busca' => NormalizadorBusca::normalizar(mb_substr($nome, 0, 60))],
                ['nome' => mb_substr($nome, 0, 60), 'criado_por' => $autor->id],
            );

            if ($etiqueta->trashed()) {
                throw new LogicException("A etiqueta \"{$etiqueta->nome}\" foi excluída. Peça ao administrador para restaurá-la, ou use outro nome.");
            }

            $ids->push($etiqueta->id);
        }

        return $ids->unique()->values()->all();
    }

    /**
     * Grava as etiquetas do formulário (campos "etiquetas" e "etiquetas_novas") no registro.
     *
     * @throws ValidationException
     */
    public static function sincronizar(Model $registro, Request $request): void
    {
        try {
            $ids = self::idsDe((array) $request->input('etiquetas', []), $request->input('etiquetas_novas'), $request->user());
        } catch (LogicException $erro) {
            throw ValidationException::withMessages(['etiquetas_novas' => $erro->getMessage()]);
        }

        $onde = MostrarEtiquetaEm::deRegistro($registro);

        if ($onde !== null) {
            $recusadas = self::query()
                ->whereIn('id', $ids)
                ->where(fn (Builder $consulta) => $consulta->whereNotNull('mostrar_em')->whereJsonDoesntContain('mostrar_em', $onde->value))
                ->pluck('nome');

            if ($recusadas->isNotEmpty()) {
                throw ValidationException::withMessages(['etiquetas' => 'Esta etiqueta não pode ser usada aqui: '.$recusadas->implode(', ').'.']);
            }
        }

        $registro->etiquetas()->sync(self::mantendoRecebida($registro, $ids, $request->user()));
    }

    /**
     * Marca a tarefa como recebida pelos responsáveis designados. Chamado ao designar.
     */
    public static function marcarRecebida(Model $registro, User $autor): void
    {
        $etiqueta = self::recebida($autor);

        if ($etiqueta !== null) {
            $registro->etiquetas()->syncWithoutDetaching([$etiqueta->id]);
        }
    }

    /**
     * Etiqueta "Recebida", criada na primeira vez. Null se estiver na Lixeira (quem restaura é o administrador).
     */
    public static function recebida(?User $autor = null): ?self
    {
        $etiqueta = self::withTrashed()->firstOrCreate(
            ['nome_busca' => NormalizadorBusca::normalizar(self::NOME_RECEBIDA)],
            ['nome' => self::NOME_RECEBIDA, 'cor' => self::COR_RECEBIDA, 'tipo' => TipoEtiqueta::Geral, 'mostrar_em' => [MostrarEtiquetaEm::Tarefa->value], 'ativo' => true, 'criado_por' => $autor?->id],
        );

        return $etiqueta->trashed() ? null : $etiqueta;
    }

    /**
     * Quem não é administrador nem advogado principal não tira a etiqueta "Recebida".
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function mantendoRecebida(Model $registro, array $ids, User $usuario): array
    {
        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            return $ids;
        }

        $recebida = self::recebida($usuario);

        if ($recebida === null || ! $registro->etiquetas()->whereKey($recebida->id)->exists()) {
            return $ids;
        }

        return collect($ids)->push($recebida->id)->unique()->values()->all();
    }

    /**
     * Etiquetas ativas. Com $onde, só as que podem ser usadas naquele tipo de registro.
     *
     * @return Collection<int, Etiqueta>
     */
    public static function ativas(?MostrarEtiquetaEm $onde = null): Collection
    {
        return self::query()
            ->where('ativo', true)
            ->when($onde, fn (Builder $consulta, MostrarEtiquetaEm $em) => $consulta->where(fn (Builder $permitidas) => $permitidas
                ->whereNull('mostrar_em')
                ->orWhereJsonContains('mostrar_em', $em->value)))
            ->orderBy('nome')
            ->get(['id', 'nome', 'cor', 'tipo', 'mostrar_em']);
    }

    /**
     * Cor do texto sobre a cor da etiqueta: branco nas escuras, texto padrão nas claras.
     */
    public function corDoTexto(): string
    {
        $hex = ltrim((string) $this->cor ?: self::COR_PADRAO, '#');
        [$r, $g, $b] = array_map('hexdec', str_split(str_pad($hex, 6, '0'), 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160 ? '#2E2E2B' : '#FFFFFF';
    }
}
