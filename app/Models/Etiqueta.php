<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Etiqueta: marcador livre de eventos, tarefas e processos (decisão do
 * administrador em 31/10/2026). Criada no próprio formulário ou em
 * Configurações › Sistema.
 */
class Etiqueta extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'cor', 'ativo', 'criado_por'];

    public const COR_PADRAO = '#8A8444';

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

        $registro->etiquetas()->sync($ids);
    }

    /**
     * @return Collection<int, Etiqueta>
     */
    public static function ativas(): Collection
    {
        return self::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'cor']);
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
