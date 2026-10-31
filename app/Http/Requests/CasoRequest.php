<?php

namespace App\Http\Requests;

use App\Enums\NivelAcesso;
use App\Enums\SituacaoCaso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Abertura direta e edição do caso (núcleo D-68 a D-76; D39).
 */
class CasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('caso') ? 'casos.editar' : 'casos.criar');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'responsaveis' => collect((array) $this->input('responsaveis', []))->filter(fn ($id): bool => filled($id))->map(fn ($id): int => (int) $id)->unique()->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editando = $this->route('caso') !== null;

        return [
            'cliente_id' => [$editando ? 'prohibited' : 'required', 'integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'polo_cliente' => [$editando ? 'prohibited' : 'nullable', Rule::in(['ativo', 'passivo'])],
            'descricao' => ['required', 'string', 'max:20000'],
            'situacao' => [$editando ? 'required' : 'prohibited', Rule::enum(SituacaoCaso::class)],
            'area_id' => ['nullable', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'nivel_acesso' => ['required', Rule::enum(NivelAcesso::class)],
            'equipe_id' => ['nullable', 'required_if:nivel_acesso,'.NivelAcesso::Equipe->value, Rule::exists('equipes', 'id')->whereNull('deleted_at')],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            // A regra de rateio é escolhida por quem gere as regras (D17, D51).
            'regra_rateio_id' => [
                $this->user()->can('gerir-regras-rateio') ? 'nullable' : 'prohibited',
                Rule::exists('regras_rateio', 'id')->where('ativo', true)->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'descricao' => 'descrição',
            'area_id' => 'área',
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
            'cliente_id.required' => 'Escolha o cliente. Todo caso nasce de um contato.',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
            'equipe_id.required_if' => 'Escolha a equipe que pode ver o caso.',
            'regra_rateio_id.prohibited' => 'Só quem gere as regras de rateio escolhe a regra do caso.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDoCaso(): array
    {
        $dados = $this->safe()->except(['cliente_id', 'polo_cliente', 'responsaveis']);

        if (($dados['nivel_acesso'] ?? null) !== NivelAcesso::Equipe->value) {
            $dados['equipe_id'] = null;
        }

        // Quem não gere as regras não mexe na regra escolhida.
        if (! $this->user()->can('gerir-regras-rateio')) {
            unset($dados['regra_rateio_id']);
        }

        return $dados;
    }

    /**
     * @return list<int>
     */
    public function responsaveis(): array
    {
        return $this->validated('responsaveis');
    }
}
