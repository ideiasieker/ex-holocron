<?php

namespace App\Http\Requests;

use App\Enums\EtapaProcesso;
use App\Enums\InstanciaProcesso;
use App\Enums\NivelAcesso;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Models\Processo;
use App\Support\Dinheiro;
use App\Support\NumeroCnj;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Processo direto (caminho 3 da D39) e edição (núcleo D-55 a D-66).
 */
class ProcessoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('processo') ? 'processos.editar' : 'processos.criar');
    }

    protected function prepareForValidation(): void
    {
        $responsaveis = collect((array) $this->input('responsaveis', []))->filter(fn ($id): bool => filled($id))->map(fn ($id): int => (int) $id)->unique()->values()->all();

        $this->merge([
            'responsaveis' => $responsaveis,
            'numero_cnj' => NumeroCnj::normalizar($this->input('numero_cnj')) ?? $this->input('numero_cnj'),
            'tribunal' => filled($this->input('tribunal')) ? mb_strtoupper(trim((string) $this->input('tribunal'))) : null,
            'segredo_justica' => $this->boolean('segredo_justica'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Processo|null $processo */
        $processo = $this->route('processo');
        $editando = $processo !== null;

        return [
            'atendimento_codigo' => [$editando ? 'prohibited' : 'nullable', 'string', 'max:36'],
            'cliente_id' => [$editando ? 'prohibited' : 'nullable', 'integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'clientes_novos' => [$editando ? 'prohibited' : 'nullable', 'array'],
            'clientes_novos.*' => ['string', 'max:255'],
            'outros_novos' => [$editando ? 'prohibited' : 'nullable', 'array'],
            'outros_novos.*' => ['string', 'max:255'],
            'qualificacao_cliente_id' => [$editando ? 'prohibited' : 'nullable', Rule::exists('qualificacoes', 'id')->where('ativo', true)],
            'qualificacao_outros_id' => [$editando ? 'prohibited' : 'nullable', Rule::exists('qualificacoes', 'id')->where('ativo', true)],
            'clientes' => [$editando ? 'prohibited' : 'nullable', 'array'],
            'clientes.*' => ['integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'outros_envolvidos' => [$editando ? 'prohibited' : 'nullable', 'array'],
            'outros_envolvidos.*' => ['integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'tipo' => ['required', Rule::enum(TipoProcesso::class)],
            'numero_cnj' => [
                'nullable',
                'required_if:tipo,'.TipoProcesso::Judicial->value,
                'prohibited_if:tipo,'.TipoProcesso::Extrajudicial->value,
                function (string $atributo, mixed $valor, Closure $falhar): void {
                    if (filled($valor) && ! NumeroCnj::valido($valor)) {
                        $falhar('O número CNJ não é válido. Confira os 20 dígitos.');
                    }
                },
                Rule::unique('processos', 'numero_cnj')->ignore($processo?->id),
            ],
            // Novo cadastro exige área. Processos importados podem ficar sem área.
            'area_id' => [$editando ? 'nullable' : 'required', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'tribunal' => ['nullable', 'string', 'max:30'],
            'orgao_julgador' => ['nullable', 'string', 'max:255'],
            'instancia' => ['nullable', Rule::enum(InstanciaProcesso::class)],
            'classe_id' => ['nullable', Rule::exists('classes_processuais', 'id')->whereNull('deleted_at')],
            'tipo_acao' => ['nullable', 'string', 'max:255'],
            'assunto' => ['nullable', 'string', 'max:255'],
            'objeto' => ['nullable', 'string', 'max:20000'],
            'valor_causa' => ['nullable', 'string', 'max:20'],
            'valor_condenacao' => ['nullable', 'string', 'max:20'],
            'situacao' => [$editando ? 'required' : 'nullable', Rule::enum(SituacaoProcesso::class)],
            'etapa' => ['nullable', Rule::enum(EtapaProcesso::class)],
            'motivo_conclusao' => ['nullable', 'string', 'max:255', 'required_if:etapa,'.EtapaProcesso::Concluido->value],
            'fase' => ['nullable', 'string', 'max:40'],
            'segredo_justica' => ['boolean'],
            'data_distribuicao' => ['nullable', 'date'],
            'nivel_acesso' => ['required', Rule::enum(NivelAcesso::class)],
            'equipe_id' => ['nullable', 'required_if:nivel_acesso,'.NivelAcesso::Equipe->value, Rule::exists('equipes', 'id')->whereNull('deleted_at')],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'papeis' => ['nullable', 'array'],
            'papeis.*' => ['nullable', 'string', 'max:40'],
            // Processo novo criado como recurso, desdobramento ou apenso de outro.
            'vinculo_origem_id' => [$editando ? 'prohibited' : 'nullable', 'integer', Rule::exists('processos', 'id')->whereNull('deleted_at')],
            'vinculo_tipo' => ['nullable', 'required_with:vinculo_origem_id', Rule::enum(TipoVinculoProcesso::class)],
            // A regra de rateio é escolhida por quem gere as regras (D17, D18, D51).
            'regra_rateio_id' => [
                $this->user()->can('gerir-regras-rateio') ? 'nullable' : 'prohibited',
                Rule::exists('regras_rateio', 'id')->where('ativo', true)->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $temCliente = filled($this->input('cliente_id')) || collect($this->input('clientes', []))->filter()->isNotEmpty() || collect($this->input('clientes_novos', []))->filter(fn ($nome) => trim((string) $nome) !== '')->isNotEmpty();

                if (! $this->route('processo') && ! $temCliente) {
                    $validator->errors()->add('clientes', 'Informe pelo menos um cliente. Todo processo nasce de um contato.');
                }

                if (filled($this->input('valor_causa')) && Dinheiro::paraDecimal($this->input('valor_causa')) === null) {
                    $validator->errors()->add('valor_causa', 'Informe o valor da causa em reais, por exemplo 10.000,00.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'numero_cnj' => 'número CNJ',
            'area_id' => 'área',
            'orgao_julgador' => 'órgão julgador',
            'instancia' => 'instância',
            'classe_id' => 'classe',
            'tipo_acao' => 'tipo de ação',
            'valor_causa' => 'valor da causa',
            'valor_condenacao' => 'valor da condenação',
            'data_distribuicao' => 'data de distribuição',
            'nivel_acesso' => 'acesso',
            'equipe_id' => 'equipe',
            'regra_rateio_id' => 'regra de rateio',
            'responsaveis.*' => 'responsável',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Escolha o cliente. Todo processo nasce de um contato.',
            'numero_cnj.required_if' => 'Processo judicial precisa do número CNJ.',
            'numero_cnj.prohibited_if' => 'Processo extrajudicial não tem número CNJ.',
            'numero_cnj.unique' => 'Já existe um processo com este número CNJ.',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
            'equipe_id.required_if' => 'Escolha a equipe que pode ver o processo.',
            'regra_rateio_id.prohibited' => 'Só quem gere as regras de rateio escolhe a regra do processo.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDoProcesso(): array
    {
        $dados = $this->safe()->except(['cliente_id', 'qualificacao_cliente_id', 'qualificacao_outros_id', 'clientes', 'clientes_novos', 'outros_envolvidos', 'outros_novos', 'responsaveis', 'papeis', 'vinculo_origem_id', 'vinculo_tipo']);

        $dados['valor_causa'] = filled($dados['valor_causa'] ?? null) ? Dinheiro::paraDecimal($dados['valor_causa']) : null;
        $dados['valor_condenacao'] = filled($dados['valor_condenacao'] ?? null) ? Dinheiro::paraDecimal($dados['valor_condenacao']) : null;

        if (($dados['nivel_acesso'] ?? null) !== NivelAcesso::Equipe->value) {
            $dados['equipe_id'] = null;
        }

        if (($dados['tipo'] ?? null) === TipoProcesso::Extrajudicial->value) {
            $dados['numero_cnj'] = null;
        }

        if (blank($dados['etapa'] ?? null)) {
            unset($dados['etapa']);
        }

        if (($dados['etapa'] ?? null) !== EtapaProcesso::Concluido->value) {
            $dados['motivo_conclusao'] = null;
        }

        if (blank($dados['situacao'] ?? null)) {
            unset($dados['situacao']);
        }

        if (! $this->user()->can('gerir-regras-rateio')) {
            unset($dados['regra_rateio_id']);
        }

        return $dados;
    }

    public function origemDoVinculo(): ?Processo
    {
        $id = $this->validated('vinculo_origem_id');

        return $id ? Processo::query()->findOrFail($id) : null;
    }

    /**
     * Responsáveis com o papel livre de cada um (núcleo D-63, D-65).
     *
     * @return array<int, array{papel: ?string}>
     */
    public function responsaveis(): array
    {
        $papeis = (array) $this->validated('papeis', []);

        return collect($this->validated('responsaveis'))
            ->mapWithKeys(fn (int $id): array => [$id => ['papel' => filled($papeis[$id] ?? null) ? trim($papeis[$id]) : null]])
            ->all();
    }
}
