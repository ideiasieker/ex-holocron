<?php

namespace App\Http\Controllers;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Models\Processo;
use App\Services\ConsultaProcessual;
use App\Support\AliasDataJud;
use App\Support\NumeroCnj;
use App\Support\TribunaisLoteOab;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Consulta de processos nos tribunais, por OAB e/ou número CNJ. Toda consulta vira um registro em
 * segundo plano, com o andamento na tela de acompanhamento. Só mostra o resultado: o cadastro é
 * feito pelas telas de processo, com confirmação da pessoa.
 */
class ConsultaProcessualController extends Controller
{
    private const DIAS_PADRAO = 180;

    private const DIAS_MAXIMO = 365;

    private const LOTE_MAXIMO = 40;

    /** Chave do item da OAB dentro de `itens` (os números CNJ usam o próprio número). */
    private const CHAVE_OAB = '__oab';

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
            'lote' => ['nullable', 'uuid'],
        ]);

        $principal = filled($dados['principal'] ?? null)
            ? Processo::query()->where('codigo_publico', $dados['principal'])->first()
            : null;

        if ($principal !== null && ! Gate::allows('ver-registro', $principal)) {
            $principal = null;
        }

        $resultadoDoLote = filled($dados['lote'] ?? null) ? $this->dadosDoLote($this->registroDoUsuario($request, $dados['lote'])) : null;

        return view('processos.consulta', [
            'dados' => $dados,
            'principal' => $principal,
            'lote' => $resultadoDoLote,
            'loteId' => $dados['lote'] ?? null,
            'tribunais' => TribunaisLoteOab::SIGLAS,
            'ufs' => ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'],
            'consultas' => ConsultaProcessualRegistro::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }

    public function lote(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'tipos' => ['required', 'array', 'min:1'],
            'tipos.*' => ['in:cnj,oab'],
            'numeros' => ['nullable', 'string', 'max:2000'],
            'oab' => ['nullable', 'string', 'max:20'],
            'uf' => ['nullable', 'string', 'size:2'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date'],
            'tribunal' => ['nullable', 'string', 'max:10'],
        ]);

        $tipos = array_values(array_unique($dados['tipos']));
        $tribunal = filled($dados['tribunal'] ?? null) ? mb_strtoupper($dados['tribunal']) : null;

        if ($tribunal !== null && ! TribunaisLoteOab::contem($tribunal)) {
            throw ValidationException::withMessages(['tribunal' => 'Tribunal inválido para o filtro.']);
        }

        $itens = [];
        $parametros = ['tribunal' => $tribunal];

        if (in_array('cnj', $tipos, true)) {
            $numeros = collect(preg_split('/[\s,;]+/', (string) ($dados['numeros'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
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

            foreach ($numeros as $numero) {
                $itens[$numero] = ['numero_cnj' => $numero, 'status' => 'na_fila'];
            }
        }

        if (in_array('oab', $tipos, true)) {
            if (blank($dados['oab'] ?? null) || blank($dados['uf'] ?? null)) {
                throw ValidationException::withMessages(['oab' => 'Informe a inscrição e a UF da OAB.']);
            }

            [$inicio, $fim] = $this->periodo($dados);
            $parametros += [
                'oab' => preg_replace('/\D/', '', $dados['oab']),
                'uf' => mb_strtoupper($dados['uf']),
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
            ];
            $itens[self::CHAVE_OAB] = ['status' => 'na_fila', 'processos' => []];
        }

        $registro = ConsultaProcessualRegistro::query()->create([
            'user_id' => $request->user()->id,
            'tipos' => $tipos,
            'parametros' => $parametros,
            'status' => 'pendente',
            'itens' => $itens,
        ]);

        ConsultarLoteCnj::dispatch($registro->id);

        return redirect()->route('processos.consulta', ['lote' => $registro->codigo_publico]);
    }

    /**
     * Busca individual: um CNJ em um tribunal escolhido. Consulta só esse processo e grava o resultado
     * como um registro de consulta, igual ao lote, sem créditos (a API é direta).
     */
    public function individual(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'tribunal' => ['required', 'string', 'max:10'],
            'numero' => ['required', 'string', 'max:40'],
        ]);

        $tribunal = mb_strtoupper($dados['tribunal']);

        if (! TribunaisLoteOab::contem($tribunal)) {
            throw ValidationException::withMessages(['tribunal' => 'Escolha um tribunal da lista.']);
        }

        $numero = NumeroCnj::normalizar($dados['numero']);

        if ($numero === null) {
            throw ValidationException::withMessages(['numero' => 'Informe um número CNJ válido (20 dígitos).']);
        }

        if (! AliasDataJud::pertenceAoTribunal($numero, $tribunal)) {
            throw ValidationException::withMessages(['numero' => 'Este número CNJ não pertence ao tribunal escolhido.']);
        }

        $registro = ConsultaProcessualRegistro::query()->create([
            'user_id' => $request->user()->id,
            'tipos' => ['cnj'],
            'parametros' => ['tribunal' => $tribunal, 'modo' => 'individual'],
            'status' => 'pendente',
            'itens' => [$numero => ['numero_cnj' => $numero, 'status' => 'na_fila']],
        ]);

        ConsultarLoteCnj::dispatch($registro->id);

        return redirect()->route('processos.consulta', ['lote' => $registro->codigo_publico]);
    }

    public function loteAcompanhar(Request $request, string $loteId): View
    {
        $registro = $this->registroDoUsuario($request, $loteId);

        return view('processos.consulta-lote', [
            'loteId' => $loteId,
            ...$this->dadosDoLote($registro),
            'consultas' => $this->consultasDoUsuario($request),
        ]);
    }

    private function registroDoUsuario(Request $request, string $loteId): ConsultaProcessualRegistro
    {
        return ConsultaProcessualRegistro::query()
            ->where('codigo_publico', $loteId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosDoLote(ConsultaProcessualRegistro $registro): array
    {
        $itens = collect($registro->itens);
        $itensCnj = $itens->reject(fn (array $item, string $chave): bool => $chave === self::CHAVE_OAB)->values();
        $oab = $itens->get(self::CHAVE_OAB);
        $processosOab = collect($oab['processos'] ?? []);

        $numeros = $itensCnj->pluck('numero_cnj')->merge($processosOab->pluck('numero_cnj'))->filter()->unique()->values()->all();
        $existentes = Processo::query()
            ->whereIn('numero_cnj', $numeros)
            ->get()
            ->filter(fn (Processo $processo): bool => Gate::allows('ver-registro', $processo))
            ->keyBy('numero_cnj')
            ->all();

        return [
            'registro' => $registro,
            'concluido' => in_array($registro->status, ['concluida', 'interrompida'], true),
            'itens' => $itensCnj,
            'oab' => $oab,
            'processosOab' => $processosOab,
            'existentes' => $existentes,
        ];
    }

    private function consultasDoUsuario(Request $request): Collection
    {
        return ConsultaProcessualRegistro::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(20)
            ->get();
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
}
