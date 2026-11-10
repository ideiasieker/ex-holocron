<?php

namespace App\Http\Requests;

use App\Enums\ModalidadeAtendimento;
use App\Enums\ResultadoAtendimento;
use App\Enums\TipoHonorario;
use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Registro e edição do atendimento (núcleo D-77 a D-82; especificação 8.1).
 */
class AtendimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('atendimento') ? 'atendimento.editar' : 'atendimento.criar');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contatos' => collect((array) $this->input('contatos', []))->filter(fn ($id): bool => filled($id))->map(fn ($id): int => (int) $id)->unique()->values()->all(),
            'responsaveis' => collect((array) $this->input('responsaveis', []))->filter(fn ($id): bool => filled($id))->map(fn ($id): int => (int) $id)->unique()->values()->all(),
            'contato_principal' => $this->filled('contato_principal') ? (int) $this->input('contato_principal') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'realizado_em' => ['required', 'date'],
            'modalidade' => ['required', Rule::enum(ModalidadeAtendimento::class)],
            'link_meet' => ['nullable', 'url:https', 'max:255'],
            'criar_meet' => ['nullable', 'boolean'],
            'link_gravacao' => ['nullable', 'url:https', 'max:255'],
            'area_id' => ['nullable', Rule::exists('areas', 'id')->whereNull('deleted_at')],
            'descricao' => ['required', 'string', 'max:20000'],
            'resultado' => ['nullable', Rule::enum(ResultadoAtendimento::class)],
            'resultado_detalhe' => ['nullable', 'string', 'max:5000'],
            'poderes_procuracao' => ['nullable', 'string', 'max:10000'],
            'clausulas_contrato' => ['nullable', 'string', 'max:10000'],
            // Documentos pedidos e registro podem ser preenchidos já no cadastro (opcionais).
            'documentos' => ['nullable', 'array', 'max:50'],
            'documentos.*' => ['nullable', 'string', 'max:255'],
            'registro' => ['nullable', 'string', 'max:10000'],
            // Proposta e tarefa opcionais: se o bloco for preenchido, os campos obrigatórios passam a valer (withValidator).
            'proposta_tipo_honorario' => ['nullable', Rule::enum(TipoHonorario::class)],
            'proposta_valor' => ['nullable', 'string', 'max:20'],
            'proposta_forma_pagamento_id' => ['nullable', 'integer', 'exists:formas_pagamento,id'],
            'proposta_condicoes' => ['nullable', 'string', 'max:5000'],
            'tarefa_descricao' => ['nullable', 'string', 'max:255'],
            'tarefa_data' => ['nullable', 'date'],
            'tarefa_detalhes' => ['nullable', 'string', 'max:5000'],
            'tarefa_responsaveis' => ['nullable', 'array', 'max:20'],
            'tarefa_responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'contatos' => ['required', 'array', 'min:1', 'max:20'],
            'contatos.*' => ['integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'contato_principal' => ['nullable', 'integer', Rule::in($this->input('contatos', []))],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'realizado_em' => 'data e hora',
            'link_meet' => 'link do Meet',
            'link_gravacao' => 'link da gravação',
            'area_id' => 'área',
            'descricao' => 'o que foi conversado',
            'resultado_detalhe' => 'detalhe do resultado',
            'poderes_procuracao' => 'poderes para procuração',
            'clausulas_contrato' => 'cláusulas do contrato',
            'contatos.*' => 'contato',
            'responsaveis.*' => 'responsável',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contatos.required' => 'Escolha ao menos um contato.',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
            'contato_principal.in' => 'O contato principal precisa estar entre os contatos do atendimento.',
            'link_meet.url' => 'O link do Meet precisa começar com https://.',
            'link_gravacao.url' => 'O link da gravação precisa começar com https://.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validador): void {
            if (filled($this->input('proposta_valor')) || filled($this->input('proposta_tipo_honorario'))) {
                if (blank($this->input('proposta_tipo_honorario'))) {
                    $validador->errors()->add('proposta_tipo_honorario', 'Escolha o tipo de honorário da proposta.');
                }
                if (Dinheiro::paraDecimal((string) $this->input('proposta_valor')) === null) {
                    $validador->errors()->add('proposta_valor', 'Informe o valor da proposta em reais, por exemplo 1.500,00.');
                }
            }

            if (filled($this->input('tarefa_descricao')) || filled($this->input('tarefa_data')) || filled($this->input('tarefa_responsaveis'))) {
                if (blank($this->input('tarefa_descricao'))) {
                    $validador->errors()->add('tarefa_descricao', 'Informe a descrição da tarefa.');
                }
                if (blank($this->input('tarefa_data'))) {
                    $validador->errors()->add('tarefa_data', 'Informe a data da tarefa.');
                } elseif (Carbon::parse($this->input('tarefa_data'))->startOfDay()->lt(today())) {
                    $validador->errors()->add('tarefa_data', 'A data da tarefa não pode ser anterior a hoje.');
                }
                if (empty($this->input('tarefa_responsaveis'))) {
                    $validador->errors()->add('tarefa_responsaveis', 'Escolha ao menos um responsável pela tarefa.');
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDoAtendimento(): array
    {
        return $this->safe()->except(['contatos', 'contato_principal', 'responsaveis']);
    }

    /**
     * @return list<int>
     */
    public function contatos(): array
    {
        return $this->validated('contatos');
    }

    public function contatoPrincipal(): int
    {
        return $this->validated('contato_principal') ?? $this->validated('contatos')[0];
    }

    /**
     * @return list<int>
     */
    public function responsaveis(): array
    {
        return $this->validated('responsaveis');
    }
}
