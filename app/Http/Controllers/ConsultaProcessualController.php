<?php

namespace App\Http\Controllers;

use App\Jobs\ConsultarLoteCnj;
use App\Models\Processo;
use App\Services\ConsultaProcessual;
use App\Support\NumeroCnj;
use App\Support\TribunaisLoteOab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/**
 * Consulta de processos nos tribunais, por OAB e/ou número CNJ. Só mostra o resultado: o
 * cadastro e o vínculo são feitos pelas telas de processo, com confirmação da pessoa.
 */
class ConsultaProcessualController extends Controller
{
    private const DIAS_PADRAO = 180;

    private const DIAS_MAXIMO = 365;

    private const LOTE_MAXIMO = 40;

    public function __construct(private ConsultaProcessual $consulta) {}

    public function index(Request $request): View
    {
        $dados = $request->validate([
            'oab' => ['nullable', 'string', 'max:20'],
            'uf' => ['nullable', 'string', 'size:2'],
            'tribunal' => ['nullable', 'string', 'max:10'],
            'numero' => ['nullable', 'string', 'max:30'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date'],
            'principal' => ['nullable', 'string', 'max:64'],
        ]);

        $principal = filled($dados['principal'] ?? null)
            ? Processo::query()->where('codigo_publico', $dados['principal'])->first()
            : null;

        if ($principal !== null && ! Gate::allows('ver-registro', $principal)) {
            $principal = null;
        }

        $resultado = ['por_numero' => null, 'por_oab' => null, 'erro' => null];

        try {
            if (filled($dados['numero'] ?? null)) {
                $digitos = preg_replace('/\D/', '', $dados['numero']);

                if (strlen($digitos) !== 20) {
                    throw ValidationException::withMessages(['numero' => 'O número CNJ tem 20 dígitos.']);
                }

                $resultado['por_numero'] = $this->consulta->porNumero($dados['numero']);
            }

            if (filled($dados['oab'] ?? null)) {
                if (blank($dados['uf'] ?? null)) {
                    throw ValidationException::withMessages(['uf' => 'Informe a UF da OAB.']);
                }

                [$inicio, $fim] = $this->periodo($dados);
                if (filled($dados['tribunal'] ?? null) && ! TribunaisLoteOab::contem(mb_strtoupper($dados['tribunal']))) {
                    throw ValidationException::withMessages(['tribunal' => 'Tribunal não aceita busca em lote por OAB.']);
                }

                $resultado['por_oab'] = $this->consulta->porOab(
                    $dados['oab'],
                    $dados['uf'],
                    $inicio,
                    $fim,
                    filled($dados['tribunal'] ?? null) ? mb_strtoupper($dados['tribunal']) : null,
                );
            }
        } catch (RuntimeException $erro) {
            $resultado['erro'] = $erro->getMessage();
        }

        return view('processos.consulta', [
            'dados' => $dados,
            'principal' => $principal,
            'resultado' => $resultado,
            'tribunais' => TribunaisLoteOab::SIGLAS,
            'ufs' => ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'],
            'existentes' => $this->existentes($resultado),
        ]);
    }

    public function lote(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'numeros' => ['required', 'string', 'max:2000'],
            'tribunal' => ['nullable', 'string', 'max:10'],
        ]);

        $tribunal = filled($dados['tribunal'] ?? null) ? mb_strtoupper($dados['tribunal']) : null;

        if ($tribunal !== null && ! TribunaisLoteOab::contem($tribunal)) {
            throw ValidationException::withMessages(['tribunal' => 'Tribunal inválido para o filtro.']);
        }

        $numeros = collect(preg_split('/[\s,;]+/', $dados['numeros'], -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $numero): ?string => NumeroCnj::normalizar($numero))
            ->filter()
            ->unique()
            ->values();

        if ($numeros->isEmpty()) {
            throw ValidationException::withMessages(['numeros' => 'Informe ao menos um número CNJ válido (20 dígitos).']);
        }

        if ($numeros->count() > self::LOTE_MAXIMO) {
            throw ValidationException::withMessages(['numeros' => 'Limite de '.self::LOTE_MAXIMO.' números por consulta.']);
        }

        $loteId = (string) Str::uuid();
        Cache::put(ConsultarLoteCnj::chave($loteId), ['concluido' => false, 'itens' => []], now()->addDay());
        ConsultarLoteCnj::dispatch($loteId, $numeros->all(), $tribunal);

        return redirect()->route('processos.consulta.lote', $loteId);
    }

    public function loteAcompanhar(string $loteId): View
    {
        $estado = Cache::get(ConsultarLoteCnj::chave($loteId));

        abort_if($estado === null, 404);

        $itens = collect($estado['itens'])->values();
        $existentes = Processo::query()
            ->whereIn('numero_cnj', $itens->pluck('numero_cnj')->all())
            ->get()
            ->filter(fn (Processo $processo): bool => Gate::allows('ver-registro', $processo))
            ->keyBy('numero_cnj')
            ->all();

        return view('processos.consulta-lote', [
            'loteId' => $loteId,
            'concluido' => (bool) $estado['concluido'],
            'itens' => $itens,
            'existentes' => $existentes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periodo(array $dados): array
    {
        $fim = filled($dados['fim'] ?? null) ? Carbon::parse($dados['fim'])->startOfDay() : now('America/Sao_Paulo')->startOfDay();
        $inicio = filled($dados['inicio'] ?? null) ? Carbon::parse($dados['inicio'])->startOfDay() : $fim->copy()->subDays(self::DIAS_PADRAO);

        if ($inicio->gt($fim) || $inicio->diffInDays($fim) > self::DIAS_MAXIMO) {
            throw ValidationException::withMessages(['inicio' => 'O período deve ter no máximo '.self::DIAS_MAXIMO.' dias e início antes do fim.']);
        }

        return [$inicio, $fim];
    }

    /**
     * Processos que já estão no Holocron e que a pessoa pode ver, pelo número CNJ.
     *
     * @param  array{por_numero: ?array<string, mixed>, por_oab: ?iterable<int, array<string, mixed>>}  $resultado
     * @return array<string, Processo>
     */
    private function existentes(array $resultado): array
    {
        $numeros = collect([$resultado['por_numero']['numero_cnj'] ?? null])
            ->merge(collect($resultado['por_oab'] ?? [])->pluck('numero_cnj'))
            ->filter()
            ->unique()
            ->values();

        if ($numeros->isEmpty()) {
            return [];
        }

        return Processo::query()
            ->whereIn('numero_cnj', $numeros->all())
            ->get()
            ->filter(fn (Processo $processo): bool => Gate::allows('ver-registro', $processo))
            ->keyBy('numero_cnj')
            ->all();
    }
}
