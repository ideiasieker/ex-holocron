<?php

namespace App\Http\Requests;

use App\Enums\ModalidadeAtendimento;
use App\Enums\ResultadoAtendimento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
