<?php

namespace App\Http\Requests;

use App\Enums\PrioridadeTarefa;
use App\Models\Tarefa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cadastro e edição da tarefa (núcleo D-42, D-43, D-47, D-49).
 */
class TarefaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('tarefa') ? 'tarefas.editar' : 'tarefas.criar');
    }

    protected function prepareForValidation(): void
    {
        $tipo = $this->input('vinculo_tipo') ?: 'nenhum';

        // A tela tem um seletor por tipo de vínculo; vale o do tipo marcado.
        $this->merge([
            'responsaveis' => collect((array) $this->input('responsaveis', []))->filter(fn ($id): bool => filled($id))->map(fn ($id): int => (int) $id)->unique()->values()->all(),
            'vinculo_tipo' => $tipo,
            'vinculo_id' => $this->input('vinculo_id') ?? $this->input('vinculo_'.$tipo),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Tarefa|null $tarefa */
        $tarefa = $this->route('tarefa');
        $tabelas = ['processo' => 'processos', 'caso' => 'casos', 'atendimento' => 'atendimentos'];
        $tipo = $this->input('vinculo_tipo');

        return [
            'descricao' => ['required', 'string', 'max:255'],
            'detalhes' => ['nullable', 'string', 'max:10000'],
            // Data nova não nasce no passado; na edição, a data já gravada pode ficar.
            'data' => [
                'required',
                'date',
                $tarefa !== null && $this->input('data') === $tarefa->data?->toDateString() ? null : 'after_or_equal:today',
            ],
            'lista_id' => ['nullable', 'required_without:lista_nova', 'integer', Rule::exists('listas_tarefas', 'id')->whereNull('deleted_at')],
            'lista_nova' => ['nullable', 'string', 'max:80'],
            'prioridade' => ['required', Rule::enum(PrioridadeTarefa::class)],
            'vinculo_tipo' => ['required', 'in:nenhum,processo,caso,atendimento'],
            'vinculo_id' => [
                'nullable',
                'required_unless:vinculo_tipo,nenhum',
                'integer',
                isset($tabelas[$tipo]) ? Rule::exists($tabelas[$tipo], 'id')->whereNull('deleted_at') : null,
            ],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'tarefa_anterior_id' => [$tarefa !== null ? 'prohibited' : 'nullable', 'integer', Rule::exists('tarefas', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'descricao' => 'descrição',
            'lista_id' => 'lista',
            'vinculo_id' => 'vínculo',
            'responsaveis.*' => 'responsável',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data.after_or_equal' => 'A data não pode ser anterior a hoje.',
            'lista_id.required_without' => 'Escolha a lista ou crie uma nova.',
            'vinculo_id.required_unless' => 'Escolha o registro do vínculo, ou marque "Sem vínculo".',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDaTarefa(): array
    {
        $tipo = $this->validated('vinculo_tipo');
        $id = $tipo === 'nenhum' ? null : (int) $this->validated('vinculo_id');

        return [
            'descricao' => trim($this->validated('descricao')),
            'detalhes' => $this->validated('detalhes'),
            'data' => $this->validated('data'),
            'prioridade' => $this->validated('prioridade'),
            'processo_id' => $tipo === 'processo' ? $id : null,
            'caso_id' => $tipo === 'caso' ? $id : null,
            'atendimento_id' => $tipo === 'atendimento' ? $id : null,
        ];
    }

    /**
     * @return list<int>
     */
    public function responsaveis(): array
    {
        return $this->validated('responsaveis');
    }
}
