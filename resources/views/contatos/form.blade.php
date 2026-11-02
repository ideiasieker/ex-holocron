@php
    $editando = $contato->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';

    $listaInicial = function (string $lista, array $campos) use ($contato): array {
        if (old($lista) !== null) {
            return array_values(array_map(function ($linha) use ($campos): array {
                $linha = array_merge(array_fill_keys($campos, ''), (array) $linha);

                foreach (['principal', 'whatsapp'] as $marcador) {
                    if (array_key_exists($marcador, $linha)) {
                        $linha[$marcador] = filter_var($linha[$marcador], FILTER_VALIDATE_BOOLEAN);
                    }
                }

                return $linha;
            }, (array) old($lista)));
        }

        return $contato->exists ? $contato->{$lista}->map(fn ($item) => $item->only(['id', ...$campos]))->values()->all() : [];
    };

    $telefones = array_map(fn ($linha) => [...$linha, 'numero' => \App\Support\CpfCnpj::digitos($linha['numero'] ?? '')], $listaInicial('telefones', ['numero', 'descricao', 'whatsapp', 'principal']));
    $emails = $listaInicial('emails', ['email', 'descricao', 'principal']);
    $enderecos = $listaInicial('enderecos', ['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf', 'descricao', 'principal']);

    // Abre a aba que tem o primeiro erro.
    $camposPorAba = [
        'complementares' => ['data_nascimento', 'profissao', 'estado_civil', 'nome_mae', 'nome_pai', 'naturalidade', 'nacionalidade', 'banco', 'agencia', 'conta', 'tipo_chave_pix', 'chave_pix', 'data_obito', 'responsavel_espolio_id', 'responsavel_espolio_nome'],
        'documentacao' => ['rg', 'rg_orgao_emissor', 'ctps', 'pis', 'titulo_eleitor', 'cnh', 'passaporte', 'certificado_reservista'],
    ];
    $primeiroErro = collect($errors->keys())->first();
    $abaComErro = collect($camposPorAba)->search(fn (array $campos): bool => in_array($primeiroErro, $campos, true)) ?: 'pessoais';

    $tipoAtual = old('tipo_pessoa', $contato->tipo_pessoa?->value ?? 'pf');
    $valor = fn (string $nome, mixed $padrao = null) => old($nome, $padrao ?? $contato->{$nome});
    $data = fn (string $nome) => old($nome, $contato->{$nome}?->format('Y-m-d'));
@endphp

<x-layouts.app :titulo="$editando ? 'Editar contato' : 'Novo contato'">
    @if ($errors->any())
        <div class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
            <p class="font-medium">Confira os campos:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ $editando ? route('contatos.update', $contato) : route('contatos.store') }}"
        x-data="fichaContato(@js([
            'aba' => $abaComErro,
            'tipo' => $tipoAtual,
            'falecido' => filled($valor('data_obito')),
            'telefones' => $telefones,
            'emails' => $emails,
            'enderecos' => $enderecos,
        ]))"
    >
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Abas do cadastro">
            @foreach (['pessoais' => 'Informações pessoais', 'complementares' => 'Informações complementares', 'documentacao' => 'Documentação'] as $chave => $titulo)
                <button
                    type="button"
                    @click="aba = '{{ $chave }}'"
                    :class="aba === '{{ $chave }}' ? 'bg-acento font-medium text-titulo' : 'bg-superficie text-texto hover:bg-acento-suave'"
                    class="rounded-pill px-4 py-2 text-base"
                >{{ $titulo }}</button>
            @endforeach
        </nav>

        {{-- Informações pessoais --}}
        <div x-show="aba === 'pessoais'" class="space-y-6">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="grid gap-x-6 md:grid-cols-2">
                    <div class="mb-4">
                        <span class="{{ $rotulo }}">Tipo</span>
                        <div class="flex gap-4 py-2 text-base">
                            @foreach (\App\Enums\TipoPessoa::cases() as $tipo)
                                <label class="flex items-center gap-2">
                                    <input type="radio" name="tipo_pessoa" value="{{ $tipo->value }}" x-model="tipo" class="accent-acento-texto">
                                    {{ $tipo->rotulo() }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="cpf_cnpj" class="{{ $rotulo }}" x-text="pessoaFisica ? 'CPF' : 'CNPJ'">CPF</label>
                        <input id="cpf_cnpj" name="cpf_cnpj" value="{{ $valor('cpf_cnpj') }}" x-mascara="cpf-cnpj" :data-tipo="tipo" inputmode="numeric" class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario">Não é obrigatório, mas não pode repetir. Sem ele, os administradores recebem um aviso para completar.</p>
                        @error('cpf_cnpj') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4 md:col-span-2">
                        <label for="nome" class="{{ $rotulo }}" x-text="pessoaFisica ? 'Nome completo' : 'Razão social'">Nome</label>
                        <input id="nome" name="nome" required maxlength="255" value="{{ $valor('nome') }}" class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario" x-text="pessoaFisica ? 'Gravado com iniciais maiúsculas (ex.: João da Silva).' : 'Gravado exatamente como digitado.'"></p>
                        @error('nome') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="nome_fantasia" class="{{ $rotulo }}">Nome fantasia</label>
                        <input id="nome_fantasia" name="nome_fantasia" maxlength="255" value="{{ $valor('nome_fantasia') }}" class="{{ $campo }}">
                    </div>

                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="atividade_economica" class="{{ $rotulo }}">Atividade econômica</label>
                        <input id="atividade_economica" name="atividade_economica" maxlength="255" value="{{ $valor('atividade_economica') }}" class="{{ $campo }}">
                    </div>

                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="tratamento_id" class="{{ $rotulo }}">Tratamento</label>
                        <select id="tratamento_id" name="tratamento_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($tratamentos as $tratamento)
                                <option value="{{ $tratamento->id }}" @selected((string) $valor('tratamento_id') === (string) $tratamento->id)>{{ $tratamento->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="pessoaFisica">
                        <x-seletor-empresas :empresas="$contato->empresas" />
                    </div>

                    <div class="mb-4">
                        <label for="origem" class="{{ $rotulo }}">Origem</label>
                        <select id="origem" name="origem" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($origens as $origem)
                                <option value="{{ $origem->value }}" @selected($valor('origem', $contato->origem?->value) === $origem->value)>{{ $origem->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-seletor-contato nome="indicado_por_id" rotulo="Indicado por" :contato="$contato->indicadoPor" ajuda="Obrigatório quando a origem é Indicação." />

                    <div class="mb-4">
                        <label for="responsavel_id" class="{{ $rotulo }}">Responsável no escritório</label>
                        <select id="responsavel_id" name="responsavel_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}" @selected((string) $valor('responsavel_id') === (string) $usuario->id)>{{ $usuario->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="codigo_pasta" class="{{ $rotulo }}">Código da pasta</label>
                        <input id="codigo_pasta" name="codigo_pasta" maxlength="30" value="{{ $valor('codigo_pasta') }}" placeholder="Ex.: CR001" class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario">Código da pasta do cliente no OneDrive, quando houver.</p>
                    </div>
                </div>
            </section>

            {{-- Telefones --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Telefones</h2>

                <template x-for="(telefone, indice) in telefones" :key="indice">
                    <div class="mb-3 flex flex-wrap items-end gap-3">
                        <input type="hidden" :name="`telefones[${indice}][id]`" :value="telefone.id ?? ''">
                        <div class="w-48">
                            <label class="{{ $rotulo }}" :for="`telefone-${indice}`">Número</label>
                            <input :id="`telefone-${indice}`" :name="`telefones[${indice}][numero]`" x-model="telefone.numero" x-mascara="telefone" inputmode="tel" class="{{ $campo }}">
                        </div>
                        <div class="min-w-40 flex-1">
                            <label class="{{ $rotulo }}" :for="`telefone-descricao-${indice}`">Descrição</label>
                            <input :id="`telefone-descricao-${indice}`" :name="`telefones[${indice}][descricao]`" x-model="telefone.descricao" maxlength="40" placeholder="Ex.: pessoal, trabalho" class="{{ $campo }}">
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-base">
                            <input type="hidden" :name="`telefones[${indice}][whatsapp]`" :value="telefone.whatsapp ? 1 : 0">
                            <input type="checkbox" x-model="telefone.whatsapp" class="size-4 accent-acento-texto"> WhatsApp
                        </label>
                        <label class="flex items-center gap-2 pb-2 text-base">
                            <input type="hidden" :name="`telefones[${indice}][principal]`" :value="telefone.principal ? 1 : 0">
                            <input type="radio" :checked="telefone.principal" @change="marcarPrincipal('telefones', indice)" class="accent-acento-texto"> Principal
                        </label>
                        <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="remover('telefones', indice)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                    </div>
                </template>
                @error('telefones.*') <p class="mb-2 text-base text-red-700">{{ $message }}</p> @enderror

                <button type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('telefones')">Incluir telefone</button>
            </section>

            {{-- E-mails --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">E-mails</h2>

                <template x-for="(email, indice) in emails" :key="indice">
                    <div class="mb-3 flex flex-wrap items-end gap-3">
                        <input type="hidden" :name="`emails[${indice}][id]`" :value="email.id ?? ''">
                        <div class="min-w-64 flex-1">
                            <label class="{{ $rotulo }}" :for="`email-${indice}`">E-mail</label>
                            <input type="email" :id="`email-${indice}`" :name="`emails[${indice}][email]`" x-model="email.email" maxlength="255" class="{{ $campo }}">
                        </div>
                        <div class="w-48">
                            <label class="{{ $rotulo }}" :for="`email-descricao-${indice}`">Descrição</label>
                            <input :id="`email-descricao-${indice}`" :name="`emails[${indice}][descricao]`" x-model="email.descricao" maxlength="40" class="{{ $campo }}">
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-base">
                            <input type="hidden" :name="`emails[${indice}][principal]`" :value="email.principal ? 1 : 0">
                            <input type="radio" :checked="email.principal" @change="marcarPrincipal('emails', indice)" class="accent-acento-texto"> Principal
                        </label>
                        <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="remover('emails', indice)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                    </div>
                </template>
                @error('emails.*') <p class="mb-2 text-base text-red-700">{{ $message }}</p> @enderror

                <button type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('emails')">Incluir e-mail</button>
            </section>

            {{-- Endereços --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Endereços</h2>

                <template x-for="(endereco, indice) in enderecos" :key="indice">
                    <div class="mb-6 rounded-card bg-superficie shadow-suave p-4">
                        <input type="hidden" :name="`enderecos[${indice}][id]`" :value="endereco.id ?? ''">
                        <div class="grid gap-3 md:grid-cols-6">
                            <div class="md:col-span-1">
                                <label class="{{ $rotulo }}" :for="`cep-${indice}`">CEP</label>
                                <input :id="`cep-${indice}`" :name="`enderecos[${indice}][cep]`" x-model="endereco.cep" x-mascara="cep" @input.debounce.300ms="buscarCep(indice)" inputmode="numeric" class="{{ $campo }} bg-superficie">
                                <p x-show="buscandoCep === indice" class="mt-1 text-base text-texto-suave">buscando…</p>
                            </div>
                            <div class="md:col-span-4">
                                <label class="{{ $rotulo }}" :for="`logradouro-${indice}`">Logradouro</label>
                                <input :id="`logradouro-${indice}`" :name="`enderecos[${indice}][logradouro]`" x-model="endereco.logradouro" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="md:col-span-1">
                                <label class="{{ $rotulo }}" :for="`numero-${indice}`">Número</label>
                                <input :id="`numero-${indice}`" :name="`enderecos[${indice}][numero]`" x-model="endereco.numero" maxlength="20" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`complemento-${indice}`">Complemento</label>
                                <input :id="`complemento-${indice}`" :name="`enderecos[${indice}][complemento]`" x-model="endereco.complemento" maxlength="100" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`bairro-${indice}`">Bairro</label>
                                <input :id="`bairro-${indice}`" :name="`enderecos[${indice}][bairro]`" x-model="endereco.bairro" maxlength="100" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="md:col-span-1">
                                <label class="{{ $rotulo }}" :for="`cidade-${indice}`">Cidade</label>
                                <input :id="`cidade-${indice}`" :name="`enderecos[${indice}][cidade]`" x-model="endereco.cidade" maxlength="100" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="md:col-span-1">
                                <label class="{{ $rotulo }}" :for="`uf-${indice}`">UF</label>
                                <input :id="`uf-${indice}`" :name="`enderecos[${indice}][uf]`" x-model="endereco.uf" maxlength="2" class="{{ $campo }} bg-superficie uppercase">
                            </div>
                            <div class="md:col-span-3">
                                <label class="{{ $rotulo }}" :for="`endereco-descricao-${indice}`">Descrição</label>
                                <input :id="`endereco-descricao-${indice}`" :name="`enderecos[${indice}][descricao]`" x-model="endereco.descricao" maxlength="40" placeholder="Ex.: residencial, comercial" class="{{ $campo }} bg-superficie">
                            </div>
                            <div class="flex items-end gap-3 md:col-span-3">
                                <label class="flex items-center gap-2 pb-2 text-base">
                                    <input type="hidden" :name="`enderecos[${indice}][principal]`" :value="endereco.principal ? 1 : 0">
                                    <input type="radio" :checked="endereco.principal" @change="marcarPrincipal('enderecos', indice)" class="accent-acento-texto"> Principal
                                </label>
                                <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="remover('enderecos', indice)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                            </div>
                        </div>
                        <p x-show="erroCep[indice]" x-text="erroCep[indice]" class="mt-2 text-base text-red-700"></p>
                    </div>
                </template>
                @error('enderecos.*') <p class="mb-2 text-base text-red-700">{{ $message }}</p> @enderror

                <button type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('enderecos')">Incluir endereço</button>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <label for="observacoes" class="{{ $rotulo }}">Observações</label>
                <textarea id="observacoes" name="observacoes" rows="3" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('observacoes') }}</textarea>

                <label class="mt-4 flex items-center gap-2 text-base">
                    <input type="hidden" name="ativo" value="0">
                    <input type="checkbox" name="ativo" value="1" @checked((bool) $valor('ativo', $contato->ativo ?? true)) class="size-4 accent-acento-texto">
                    Ativo
                </label>
            </section>
        </div>

        {{-- Informações complementares --}}
        <div x-show="aba === 'complementares'" x-cloak class="space-y-6">
            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="pessoaFisica">
                <div class="grid gap-x-6 md:grid-cols-3">
                    <div class="mb-4">
                        <label for="data_nascimento" class="{{ $rotulo }}">Data de nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" value="{{ $data('data_nascimento') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="profissao" class="{{ $rotulo }}">Profissão</label>
                        <input id="profissao" name="profissao" maxlength="100" value="{{ $valor('profissao') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="estado_civil" class="{{ $rotulo }}">Estado civil</label>
                        <select id="estado_civil" name="estado_civil" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($estadosCivis as $estadoCivil)
                                <option value="{{ $estadoCivil->value }}" @selected($valor('estado_civil', $contato->estado_civil?->value) === $estadoCivil->value)>{{ $estadoCivil->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="nome_mae" class="{{ $rotulo }}">Nome da mãe</label>
                        <input id="nome_mae" name="nome_mae" maxlength="255" value="{{ $valor('nome_mae') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="nome_pai" class="{{ $rotulo }}">Nome do pai</label>
                        <input id="nome_pai" name="nome_pai" maxlength="255" value="{{ $valor('nome_pai') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="naturalidade" class="{{ $rotulo }}">Naturalidade</label>
                        <input id="naturalidade" name="naturalidade" maxlength="100" value="{{ $valor('naturalidade') }}" placeholder="Cidade/UF" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="nacionalidade" class="{{ $rotulo }}">Nacionalidade</label>
                        <input id="nacionalidade" name="nacionalidade" maxlength="60" value="{{ $valor('nacionalidade') }}" class="{{ $campo }}">
                    </div>
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Dados bancários</h2>
                <div class="grid gap-x-6 md:grid-cols-3">
                    <div class="mb-4">
                        <label for="banco" class="{{ $rotulo }}">Banco</label>
                        <input id="banco" name="banco" maxlength="100" value="{{ $valor('banco') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="agencia" class="{{ $rotulo }}">Agência</label>
                        <input id="agencia" name="agencia" maxlength="20" value="{{ $valor('agencia') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="conta" class="{{ $rotulo }}">Conta</label>
                        <input id="conta" name="conta" maxlength="30" value="{{ $valor('conta') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="tipo_chave_pix" class="{{ $rotulo }}">Tipo da chave Pix</label>
                        <select id="tipo_chave_pix" name="tipo_chave_pix" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($tiposChavePix as $tipoChave)
                                <option value="{{ $tipoChave->value }}" @selected($valor('tipo_chave_pix', $contato->tipo_chave_pix?->value) === $tipoChave->value)>{{ $tipoChave->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4 md:col-span-2">
                        <label for="chave_pix" class="{{ $rotulo }}">Chave Pix</label>
                        <input id="chave_pix" name="chave_pix" maxlength="100" value="{{ $valor('chave_pix') }}" class="{{ $campo }}">
                        @error('chave_pix') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="pessoaFisica">
                <h2 class="mb-1 font-semibold text-titulo">Óbito</h2>
                <p class="mb-4 text-base text-texto-secundario">O contato continua nos registros. Ao informar a data, os responsáveis pelos casos, processos e tarefas ligados a ele são avisados.</p>

                <div class="grid gap-x-6 md:grid-cols-3">
                    <div class="mb-4">
                        <label for="data_obito" class="{{ $rotulo }}">Data do óbito</label>
                        <input type="date" id="data_obito" name="data_obito" value="{{ $data('data_obito') }}" @input="falecido = $event.target.value !== ''" class="{{ $campo }}">
                        @error('data_obito') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2" x-show="falecido">
                        <x-seletor-contato nome="responsavel_espolio_id" rotulo="Responsável pelo espólio" :contato="$contato->responsavelEspolio" tipo="pf" />

                        <div class="mb-4">
                            <label for="responsavel_espolio_nome" class="{{ $rotulo }}">Ou cadastre um novo contato como responsável</label>
                            <input id="responsavel_espolio_nome" name="responsavel_espolio_nome" maxlength="255" value="{{ old('responsavel_espolio_nome') }}" placeholder="Nome completo" class="{{ $campo }}">
                            <p class="mt-1 text-base text-texto-secundario">Cria o contato só com o nome. Complete o cadastro dele depois.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Documentação --}}
        <div x-show="aba === 'documentacao'" x-cloak>
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <p class="mb-4 text-base text-texto-secundario" x-show="! pessoaFisica">Os documentos abaixo são de pessoa física. Para empresa, o CNPJ fica em Informações pessoais.</p>
                <div class="grid gap-x-6 md:grid-cols-3">
                    <div class="mb-4">
                        <label for="rg" class="{{ $rotulo }}">RG</label>
                        <input id="rg" name="rg" maxlength="20" value="{{ $valor('rg') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="rg_orgao_emissor" class="{{ $rotulo }}">Órgão emissor do RG</label>
                        <input id="rg_orgao_emissor" name="rg_orgao_emissor" maxlength="30" value="{{ $valor('rg_orgao_emissor') }}" placeholder="Ex.: Detran/RJ" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="ctps" class="{{ $rotulo }}">CTPS</label>
                        <input id="ctps" name="ctps" maxlength="30" value="{{ $valor('ctps') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="pis" class="{{ $rotulo }}">PIS</label>
                        <input id="pis" name="pis" value="{{ $valor('pis') }}" x-mascara="digitos:11" inputmode="numeric" class="{{ $campo }}">
                        @error('pis') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label for="titulo_eleitor" class="{{ $rotulo }}">Título de eleitor</label>
                        <input id="titulo_eleitor" name="titulo_eleitor" value="{{ $valor('titulo_eleitor') }}" x-mascara="digitos:12" inputmode="numeric" class="{{ $campo }}">
                        @error('titulo_eleitor') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label for="cnh" class="{{ $rotulo }}">CNH</label>
                        <input id="cnh" name="cnh" value="{{ $valor('cnh') }}" x-mascara="digitos:11" inputmode="numeric" class="{{ $campo }}">
                        @error('cnh') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4">
                        <label for="passaporte" class="{{ $rotulo }}">Passaporte</label>
                        <input id="passaporte" name="passaporte" maxlength="20" value="{{ $valor('passaporte') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4">
                        <label for="certificado_reservista" class="{{ $rotulo }}">Certificado de reservista</label>
                        <input id="certificado_reservista" name="certificado_reservista" maxlength="30" value="{{ $valor('certificado_reservista') }}" class="{{ $campo }}">
                    </div>
                </div>
            </section>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">
                {{ $editando ? 'Salvar alterações' : 'Cadastrar contato' }}
            </button>
            <a href="{{ $editando ? route('contatos.show', $contato) : route('contatos.index') }}" class="rounded-pill px-4 py-2 text-base text-acento-forte hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
