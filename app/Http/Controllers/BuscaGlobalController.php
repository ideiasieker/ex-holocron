<?php

namespace App\Http\Controllers;

use App\Enums\Modulo;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Support\NormalizadorBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Busca global da topbar (tarefa D2): a partir do 2º caractere, ignorando
 * acentos e maiúsculas. Respeita os três eixos de permissão: só busca nos
 * módulos que o usuário acessa e só mostra os registros que ele pode ver.
 */
class BuscaGlobalController extends Controller
{
    private const POR_GRUPO = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q', ''));
        $usuario = $request->user();

        if (mb_strlen($termo) < 2) {
            return response()->json(['grupos' => []]);
        }

        $digitos = preg_replace('/\D/', '', $termo);
        $grupos = [];

        if (Gate::forUser($usuario)->allows(Modulo::Contatos->value.'.acessar')) {
            $grupos[] = $this->grupo('Contatos', Contato::query()->pesquisar($termo)
                ->when(strlen($digitos) >= 3, fn (Builder $consulta) => $consulta->orWhere('cpf_cnpj', 'like', "%{$digitos}%"))
                ->orderBy('nome')->limit(self::POR_GRUPO)->get()
                ->map(fn (Contato $contato): array => [
                    'titulo' => $contato->nome,
                    'detalhe' => $contato->perfil->rotulo(),
                    'url' => route('em-construcao', 'area-de-trabalho-contatos'),
                ]));
        }

        if (Gate::forUser($usuario)->allows(Modulo::Processos->value.'.acessar')) {
            $grupos[] = $this->grupo('Processos', Processo::query()
                ->where(function (Builder $consulta) use ($termo, $digitos): void {
                    $consulta->pesquisar($termo)
                        ->orWhereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                    if (strlen($digitos) >= 3) {
                        $consulta->orWhere('numero_cnj', 'like', "%{$digitos}%");
                    }
                })
                ->latest('id')->limit(self::POR_GRUPO * 3)->get()
                ->filter(fn (Processo $processo): bool => Gate::forUser($usuario)->allows('ver-registro', $processo))
                ->take(self::POR_GRUPO)
                ->map(fn (Processo $processo): array => [
                    'titulo' => $processo->numeroCnjFormatado() ?? 'Extrajudicial · '.Str::limit((string) $processo->objeto, 40),
                    'detalhe' => $processo->tipo_acao ?? $processo->tipo->rotulo(),
                    'url' => route('em-construcao', 'juridico-processos'),
                ]));
        }

        if (Gate::forUser($usuario)->allows(Modulo::Casos->value.'.acessar')) {
            $grupos[] = $this->grupo('Casos', Caso::query()
                ->where(function (Builder $consulta) use ($termo): void {
                    $consulta->whereHas('contatos', fn (Builder $contatos) => $contatos->pesquisar($termo))
                        ->orWhere('descricao', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $termo).'%');
                })
                ->latest('id')->limit(self::POR_GRUPO * 3)->get()
                ->filter(fn (Caso $caso): bool => Gate::forUser($usuario)->allows('ver-registro', $caso))
                ->take(self::POR_GRUPO)
                ->map(fn (Caso $caso): array => [
                    'titulo' => Str::limit($caso->descricao, 60),
                    'detalhe' => $caso->situacao->rotulo(),
                    'url' => route('em-construcao', 'juridico-casos'),
                ]));
        }

        if (Gate::forUser($usuario)->allows(Modulo::Tarefas->value.'.acessar')) {
            $grupos[] = $this->grupo('Tarefas', Tarefa::query()->pesquisar($termo)
                ->orderBy('data')->limit(self::POR_GRUPO)->get()
                ->map(fn (Tarefa $tarefa): array => [
                    'titulo' => $tarefa->descricao,
                    'detalhe' => $tarefa->situacao->rotulo().' · '.$tarefa->data->format('d/m/Y'),
                    'url' => route('em-construcao', 'area-de-trabalho-tarefas'),
                ]));
        }

        return response()->json([
            'termo' => NormalizadorBusca::normalizar($termo),
            'grupos' => array_values(array_filter($grupos, fn (array $grupo): bool => $grupo['itens'] !== [])),
        ]);
    }

    /**
     * @param  iterable<array{titulo: string, detalhe: string, url: string}>  $itens
     * @return array{nome: string, itens: list<array{titulo: string, detalhe: string, url: string}>}
     */
    private function grupo(string $nome, iterable $itens): array
    {
        return ['nome' => $nome, 'itens' => collect($itens)->values()->all()];
    }
}
