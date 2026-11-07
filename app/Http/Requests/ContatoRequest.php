<?php

namespace App\Http\Requests;

use App\Enums\EstadoCivil;
use App\Enums\OrigemContato;
use App\Enums\TipoChavePix;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Support\CpfCnpj;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cadastro e edição do contato (especificação 8.1 e 8.7; núcleo D-90 a D-100).
 */
class ContatoRequest extends FormRequest
{
    private const SO_DIGITOS = ['cpf_cnpj', 'pis', 'titulo_eleitor', 'cnh'];

    public function authorize(): bool
    {
        return $this->user()->can($this->route('contato') ? 'contatos.editar' : 'contatos.criar');
    }

    /**
     * Tira as máscaras e descarta as linhas em branco das listas.
     */
    protected function prepareForValidation(): void
    {
        $dados = [];

        foreach (self::SO_DIGITOS as $campo) {
            if ($this->filled($campo)) {
                $dados[$campo] = CpfCnpj::digitos($this->input($campo));
            }
        }

        // Contato não falecido: os dados do óbito são zerados, para não ficarem gravados por engano.
        if ($this->input('contato_falecido') === '0') {
            foreach (['data_obito', 'local_obito', 'cartorio_obito', 'livro_obito', 'pagina_obito', 'termo_obito', 'testamento', 'bens_inventariar', 'descricao_bens', 'inventariante_nome', 'inventariante_contato', 'herdeiros'] as $campo) {
                $dados[$campo] = null;
            }
        }

        // Herdeiros: linhas sem nome são descartadas.
        $dados['herdeiros'] = collect((array) $this->input('herdeiros', []))
            ->filter(fn ($herdeiro): bool => is_array($herdeiro) && trim((string) ($herdeiro['nome'] ?? '')) !== '')
            ->map(fn (array $herdeiro): array => ['nome' => trim($herdeiro['nome']), 'parentesco' => trim((string) ($herdeiro['parentesco'] ?? ''))])
            ->values()
            ->all();

        $dados['telefones'] = $this->linhas('telefones', ['numero'], fn (array $linha): array => [
            ...$linha,
            'numero' => CpfCnpj::digitos($linha['numero'] ?? ''),
        ]);
        $dados['emails'] = $this->linhas('emails', ['email']);
        $dados['enderecos'] = $this->linhas('enderecos', ['cep', 'logradouro', 'numero', 'bairro', 'cidade'], fn (array $linha): array => [
            ...$linha,
            'cep' => filled($linha['cep'] ?? null) ? CpfCnpj::digitos($linha['cep']) : null,
        ]);

        $this->merge($dados);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Contato|null $contato */
        $contato = $this->route('contato');
        $pessoaFisica = $this->input('tipo_pessoa') === TipoPessoa::Fisica->value;

        return [
            'tipo_pessoa' => ['required', Rule::enum(TipoPessoa::class)],
            'nome' => ['required', 'string', 'max:255'],
            'apelido' => ['nullable', 'string', 'max:100'],
            'sites_redes' => ['nullable', 'array', 'max:20'],
            'sites_redes.*' => ['nullable', 'string', 'max:255'],
            'nome_fantasia' => ['nullable', 'string', 'max:255'],
            'cpf_cnpj' => [
                'nullable',
                'string',
                $pessoaFisica ? 'size:11' : 'size:14',
                function (string $atributo, mixed $valor, Closure $falhar): void {
                    if (! CpfCnpj::valido($valor)) {
                        $falhar('O :attribute não é válido. Confira os dígitos.');
                    }
                },
                Rule::unique('contatos', 'cpf_cnpj')->ignore($contato?->id),
            ],
            'tratamento_id' => ['nullable', Rule::exists('tratamentos', 'id')->where('ativo', true)->whereNull('deleted_at')],
            'origem' => ['nullable', Rule::enum(OrigemContato::class)],
            'indicado_por_id' => ['nullable', 'required_if:origem,'.OrigemContato::Indicacao->value, $this->outroContato($contato)],
            'responsaveis' => ['nullable', 'array'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'pessoa_juridica_id' => ['nullable', $this->outroContato($contato, TipoPessoa::Juridica)],
            'empresas' => ['nullable', 'array', 'max:20'],
            'empresas.*' => ['integer', $this->outroContato($contato, TipoPessoa::Juridica)],
            'codigo_pasta' => ['nullable', 'string', 'max:30'],
            'atividade_economica' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'ativo' => ['boolean'],

            'telefones' => ['array', 'max:20'],
            'telefones.*.id' => ['nullable', 'integer'],
            'telefones.*.numero' => ['required', 'digits_between:10,11'],
            'telefones.*.tipo_telefone_id' => ['nullable', 'integer', Rule::exists('tipos_telefone', 'id')->whereNull('deleted_at')],
            'telefones.*.descricao' => ['nullable', 'string', 'max:40'],
            'telefones.*.whatsapp' => ['boolean'],
            'telefones.*.principal' => ['boolean'],

            'emails' => ['array', 'max:20'],
            'emails.*.id' => ['nullable', 'integer'],
            'emails.*.email' => ['required', 'email', 'max:255'],
            'emails.*.tipo_email_id' => ['nullable', 'integer', Rule::exists('tipos_email', 'id')->whereNull('deleted_at')],
            'emails.*.descricao' => ['nullable', 'string', 'max:40'],
            'emails.*.principal' => ['boolean'],

            'enderecos' => ['array', 'max:10'],
            'enderecos.*.id' => ['nullable', 'integer'],
            'enderecos.*.tipo_endereco_id' => ['nullable', 'integer', Rule::exists('tipos_endereco', 'id')->whereNull('deleted_at')],
            'enderecos.*.cep' => ['nullable', 'digits:8'],
            'enderecos.*.logradouro' => ['nullable', 'string', 'max:255'],
            'enderecos.*.numero' => ['nullable', 'string', 'max:20'],
            'enderecos.*.complemento' => ['nullable', 'string', 'max:100'],
            'enderecos.*.bairro' => ['nullable', 'string', 'max:100'],
            'enderecos.*.cidade' => ['nullable', 'string', 'max:100'],
            'enderecos.*.uf' => ['nullable', 'alpha', 'size:2'],
            'enderecos.*.descricao' => ['nullable', 'string', 'max:40'],
            'enderecos.*.principal' => ['boolean'],

            'data_nascimento' => ['nullable', 'date', 'before_or_equal:today'],
            'profissao' => ['nullable', 'string', 'max:100'],
            'estado_civil' => ['nullable', Rule::enum(EstadoCivil::class)],
            'nome_mae' => ['nullable', 'string', 'max:255'],
            'nome_pai' => ['nullable', 'string', 'max:255'],
            'naturalidade' => ['nullable', 'string', 'max:100'],
            'nacionalidade' => ['nullable', 'string', 'max:60'],
            'banco' => ['nullable', 'string', 'max:100'],
            'agencia' => ['nullable', 'string', 'max:20'],
            'conta' => ['nullable', 'string', 'max:30'],
            'tipo_chave_pix' => ['nullable', 'required_with:chave_pix', Rule::enum(TipoChavePix::class)],
            'chave_pix' => ['nullable', 'string', 'max:100'],

            'rg' => ['nullable', 'string', 'max:20'],
            'rg_orgao_emissor' => ['nullable', 'string', 'max:30'],
            'ctps' => ['nullable', 'string', 'max:30'],
            'pis' => ['nullable', 'digits:11'],
            'titulo_eleitor' => ['nullable', 'digits:12'],
            'cnh' => ['nullable', 'digits:11'],
            'passaporte' => ['nullable', 'string', 'max:20'],
            'certificado_reservista' => ['nullable', 'string', 'max:30'],

            'data_obito' => ['nullable', 'date', 'before_or_equal:today'],
            'local_obito' => ['nullable', 'string', 'max:255'],
            'cartorio_obito' => ['nullable', 'string', 'max:255'],
            'livro_obito' => ['nullable', 'string', 'max:30'],
            'pagina_obito' => ['nullable', 'string', 'max:30'],
            'termo_obito' => ['nullable', 'string', 'max:30'],
            'testamento' => ['nullable', 'in:sim,nao,nao_sabe'],
            'bens_inventariar' => ['nullable', 'in:sim,nao,nao_sabe'],
            'descricao_bens' => ['nullable', 'string', 'max:5000'],
            'inventariante_nome' => ['nullable', 'string', 'max:255'],
            'inventariante_contato' => ['nullable', 'string', 'max:255'],
            'herdeiros' => ['nullable', 'array', 'max:30'],
            'herdeiros.*.nome' => ['nullable', 'string', 'max:255'],
            'herdeiros.*.parentesco' => ['nullable', 'string', 'max:60'],
            'conta_tipo' => ['nullable', 'in:corrente,poupanca'],
            'inscricao_estadual' => ['nullable', 'string', 'max:40'],
            'inscricao_municipal' => ['nullable', 'string', 'max:40'],
            'optante_simples' => ['nullable', 'in:sim,nao'],
            'cargo' => ['nullable', 'string', 'max:100'],
            'responsavel_espolio_id' => ['nullable', $this->outroContato($contato)],
            'responsavel_espolio_nome' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Falecido exige responsável pelo espólio (D-98, D-100).
                if ($this->filled('data_obito') && ! $this->filled('responsavel_espolio_id') && ! $this->filled('responsavel_espolio_nome')) {
                    $validator->errors()->add('responsavel_espolio_id', 'Informe o responsável pelo espólio.');
                }

                if ($this->filled('chave_pix') && ! $this->chavePixValida()) {
                    $validator->errors()->add('chave_pix', 'A chave Pix não confere com o tipo escolhido.');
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
            'tipo_pessoa' => 'tipo',
            'cpf_cnpj' => $this->input('tipo_pessoa') === TipoPessoa::Juridica->value ? 'CNPJ' : 'CPF',
            'indicado_por_id' => 'quem indicou',
            'pessoa_juridica_id' => 'empresa',
            'empresas.*' => 'empresa',
            'telefones.*.numero' => 'telefone',
            'emails.*.email' => 'e-mail',
            'enderecos.*.cep' => 'CEP',
            'enderecos.*.uf' => 'UF',
            'data_nascimento' => 'data de nascimento',
            'data_obito' => 'data de óbito',
            'tipo_chave_pix' => 'tipo da chave Pix',
            'titulo_eleitor' => 'título de eleitor',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cpf_cnpj.size' => 'O :attribute precisa ter '.($this->input('tipo_pessoa') === TipoPessoa::Juridica->value ? '14' : '11').' dígitos.',
            'cpf_cnpj.unique' => 'Já existe um contato com este :attribute.',
            'indicado_por_id.required_if' => 'Escolha quem indicou.',
            'telefones.*.numero.digits_between' => 'O telefone precisa ter DDD e 8 ou 9 dígitos.',
        ];
    }

    /**
     * Contato existente e diferente do próprio registro.
     */
    private function outroContato(?Contato $contato, ?TipoPessoa $tipo = null): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falhar) use ($contato, $tipo): void {
            $existe = Contato::query()
                ->whereKey($valor)
                ->when($contato, fn ($consulta) => $consulta->whereKeyNot($contato->id))
                ->when($tipo, fn ($consulta) => $consulta->where('tipo_pessoa', $tipo))
                ->exists();

            if (! $existe) {
                $falhar('Escolha um contato da lista.');
            }
        };
    }

    private function chavePixValida(): bool
    {
        $chave = trim((string) $this->input('chave_pix'));

        return match (TipoChavePix::tryFrom((string) $this->input('tipo_chave_pix'))) {
            TipoChavePix::CpfCnpj => CpfCnpj::valido($chave),
            TipoChavePix::Email => filter_var($chave, FILTER_VALIDATE_EMAIL) !== false,
            TipoChavePix::Telefone => (bool) preg_match('/^\+?\d{10,13}$/', (string) preg_replace('/[\s().-]/', '', $chave)),
            TipoChavePix::Aleatoria => (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $chave),
            null => false,
        };
    }

    /**
     * Linhas da lista que têm ao menos um campo preenchido, com "id",
     * "whatsapp" e "principal" convertidos.
     *
     * @param  list<string>  $camposQueContam
     * @return list<array<string, mixed>>
     */
    private function linhas(string $lista, array $camposQueContam, ?Closure $ajustar = null): array
    {
        $linhas = [];

        foreach ((array) $this->input($lista, []) as $linha) {
            if (! is_array($linha) || collect($camposQueContam)->every(fn (string $campo): bool => blank($linha[$campo] ?? null))) {
                continue;
            }

            $linha['id'] = filled($linha['id'] ?? null) ? (int) $linha['id'] : null;
            $linha['principal'] = filter_var($linha['principal'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($lista === 'telefones') {
                $linha['whatsapp'] = filter_var($linha['whatsapp'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }

            $linhas[] = $ajustar ? $ajustar($linha) : $linha;
        }

        return $linhas;
    }

    /**
     * Dados validados, com os campos vazios como null e "ativo" sempre presente.
     *
     * @return array<string, mixed>
     */
    public function dadosDoContato(): array
    {
        $dados = $this->validated();
        $dados['ativo'] = $this->boolean('ativo', true);
        $dados['responsaveis'] = array_values(array_unique(array_map('intval', $dados['responsaveis'] ?? [])));

        foreach (['telefones', 'emails', 'enderecos'] as $lista) {
            $dados[$lista] = array_map(
                fn (array $linha): array => array_map(fn ($valor) => $valor === '' ? null : $valor, $linha),
                $dados[$lista] ?? [],
            );
        }

        return $dados;
    }
}
