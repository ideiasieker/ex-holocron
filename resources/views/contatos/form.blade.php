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

    $telefones = array_map(fn ($linha) => [...$linha, 'numero' => \App\Support\CpfCnpj::digitos($linha['numero'] ?? '')], $listaInicial('telefones', ['tipo_telefone_id', 'numero', 'descricao', 'whatsapp', 'principal']));
    $emails = $listaInicial('emails', ['tipo_email_id', 'email', 'descricao', 'principal']);
    $enderecos = $listaInicial('enderecos', ['tipo_endereco_id', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf', 'descricao', 'principal']);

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

        {{-- Linha fixa: tipo de pessoa (física ou jurídica), acima das abas. --}}
        <div class="mb-4 flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave">
            <span class="{{ $rotulo }}">Tipo</span>
            <div class="flex gap-4 text-base">
                @foreach (\App\Enums\TipoPessoa::cases() as $tipo)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="tipo_pessoa" value="{{ $tipo->value }}" x-model="tipo" class="accent-acento-texto">
                        {{ $tipo->rotulo() }}
                    </label>
                @endforeach
            </div>
        </div>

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

        {{-- Informações pessoais: pessoa física na ordem da ficha. O restante do cadastro fica em "Outros dados", no fim da aba. --}}
        <div x-show="aba === 'pessoais'" class="space-y-6">
            {{-- 1 e 2: nome, etiquetas, apelido e tratamento --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="grid gap-x-6 md:grid-cols-6">
                    <div class="mb-4 md:col-span-6">
                        <label for="nome" class="{{ $rotulo }}" x-text="pessoaFisica ? 'Nome' : 'Razão social'">Nome</label>
                        <input id="nome" name="nome" required maxlength="255" value="{{ $valor('nome') }}" class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario" x-show="pessoaFisica">Gravado com iniciais maiúsculas (ex.: João da Silva).</p>
                        @error('nome') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <x-etiquetas em="contato" :selecionadas="$contato->exists ? $contato->etiquetas->pluck('id')->all() : []" />
                    </div>

                    <div class="mb-4 md:col-span-2" x-show="pessoaFisica">
                        <label for="apelido" class="{{ $rotulo }}">Apelido</label>
                        <input id="apelido" name="apelido" maxlength="100" value="{{ $valor('apelido') }}" class="{{ $campo }}">
                        @error('apelido') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4 md:col-span-2" x-show="pessoaFisica">
                        <label for="tratamento_id" class="{{ $rotulo }}">Tratamento</label>
                        <select id="tratamento_id" name="tratamento_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($tratamentos as $tratamento)
                                <option value="{{ $tratamento->id }}" @selected((string) $valor('tratamento_id') === (string) $tratamento->id)>{{ $tratamento->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            {{-- 3: telefone, com tipo da lista configurável e número --}}
            <section data-personalizavel="contatos.form.bloco_telefone" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Telefone</h2>

                <template x-for="(telefone, indice) in telefones" :key="indice">
                    <div class="mb-3 flex flex-wrap items-end gap-3">
                        <input type="hidden" :name="`telefones[${indice}][id]`" :value="telefone.id ?? ''">
                        <div class="w-56">
                            <label class="{{ $rotulo }}" :for="`telefone-tipo-${indice}`">Tipo</label>
                            <select :id="`telefone-tipo-${indice}`" :name="`telefones[${indice}][tipo_telefone_id]`" class="{{ $campo }}">
                                <option value="">—</option>
                                @foreach ($tiposTelefone as $tipo)
                                    <option value="{{ $tipo->id }}" :selected="String(telefone.tipo_telefone_id ?? '') === '{{ $tipo->id }}'">{{ $tipo->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="w-48">
                            <label class="{{ $rotulo }}" :for="`telefone-${indice}`">Número</label>
                            <input :id="`telefone-${indice}`" :name="`telefones[${indice}][numero]`" x-model="telefone.numero" x-mascara="telefone" inputmode="tel" class="{{ $campo }}">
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

                <button data-personalizavel="contatos.form.botao_adicionar_telefone" type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('telefones')"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Adicionar telefone</button>
            </section>

            {{-- 4: e-mail, com tipo da lista configurável e endereço --}}
            <section data-personalizavel="contatos.form.bloco_e_mail" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">E-mail</h2>

                <template x-for="(email, indice) in emails" :key="indice">
                    <div class="mb-3 flex flex-wrap items-end gap-3">
                        <input type="hidden" :name="`emails[${indice}][id]`" :value="email.id ?? ''">
                        <div class="w-56">
                            <label class="{{ $rotulo }}" :for="`email-tipo-${indice}`">Tipo</label>
                            <select :id="`email-tipo-${indice}`" :name="`emails[${indice}][tipo_email_id]`" class="{{ $campo }}">
                                <option value="">—</option>
                                @foreach ($tiposEmail as $tipo)
                                    <option value="{{ $tipo->id }}" :selected="String(email.tipo_email_id ?? '') === '{{ $tipo->id }}'">{{ $tipo->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-64 flex-1">
                            <label class="{{ $rotulo }}" :for="`email-${indice}`">E-mail</label>
                            <input type="email" :id="`email-${indice}`" :name="`emails[${indice}][email]`" x-model="email.email" maxlength="255" class="{{ $campo }}">
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-base">
                            <input type="hidden" :name="`emails[${indice}][principal]`" :value="email.principal ? 1 : 0">
                            <input type="radio" :checked="email.principal" @change="marcarPrincipal('emails', indice)" class="accent-acento-texto"> Principal
                        </label>
                        <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="remover('emails', indice)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                    </div>
                </template>
                @error('emails.*') <p class="mb-2 text-base text-red-700">{{ $message }}</p> @enderror

                <button data-personalizavel="contatos.form.botao_adicionar_e_mail" type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('emails')"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Adicionar e-mail</button>
            </section>

            {{-- 5: sites e redes sociais (quantos forem necessários) --}}
            <section data-personalizavel="contatos.form.bloco_site_e_redes_sociais" class="rounded-card bg-superficie p-6 shadow-suave" x-data="{ sites: @js(old('sites_redes', $contato->sites_redes ?? [])) }">
                <h2 class="mb-4 font-semibold text-titulo">Site e redes sociais</h2>

                {{-- Campo oculto: quando a lista fica vazia, o envio ainda limpa os sites já gravados. --}}
                <input type="hidden" name="sites_redes[]" value="">

                <template x-for="(site, indice) in sites" :key="indice">
                    <div class="mb-3 flex items-end gap-3">
                        <div class="flex-1">
                            <label class="{{ $rotulo }}" :for="`site-${indice}`">Site ou rede</label>
                            <input :id="`site-${indice}`" name="sites_redes[]" x-model="sites[indice]" maxlength="255" placeholder="Ex.: https://… ou @usuario" class="{{ $campo }}">
                        </div>
                        <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="sites.splice(indice, 1)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                    </div>
                </template>
                @error('sites_redes.*') <p class="mb-2 text-base text-red-700">{{ $message }}</p> @enderror

                <button data-personalizavel="contatos.form.botao_adicionar_site_ou_rede" type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="sites.push('')"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Adicionar site ou rede</button>
            </section>

            {{-- 6 a 9: endereço (tipo, CEP com preenchimento automático, logradouro, número, bairro, complemento, cidade e estado) --}}
            <section data-personalizavel="contatos.form.bloco_endereco" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Endereço</h2>

                <template x-for="(endereco, indice) in enderecos" :key="indice">
                    <div class="mb-6 rounded-card bg-superficie p-4 shadow-suave ring-1 ring-borda">
                        <input type="hidden" :name="`enderecos[${indice}][id]`" :value="endereco.id ?? ''">
                        <div class="grid gap-x-6 gap-y-3 md:grid-cols-6">
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`endereco-tipo-${indice}`">Tipo</label>
                                <select :id="`endereco-tipo-${indice}`" :name="`enderecos[${indice}][tipo_endereco_id]`" class="{{ $campo }}">
                                    <option value="">—</option>
                                    @foreach ($tiposEndereco as $tipo)
                                        <option value="{{ $tipo->id }}" :selected="String(endereco.tipo_endereco_id ?? '') === '{{ $tipo->id }}'">{{ $tipo->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`cep-${indice}`">CEP</label>
                                <input :id="`cep-${indice}`" :name="`enderecos[${indice}][cep]`" x-model="endereco.cep" x-mascara="cep" @input.debounce.300ms="buscarCep(indice)" inputmode="numeric" class="{{ $campo }}">
                                <p x-show="buscandoCep === indice" class="mt-1 text-base text-texto-suave">buscando…</p>
                            </div>
                            <div class="md:col-span-6"></div>

                            <div class="md:col-span-4">
                                <label class="{{ $rotulo }}" :for="`logradouro-${indice}`">Rua / logradouro</label>
                                <input :id="`logradouro-${indice}`" :name="`enderecos[${indice}][logradouro]`" x-model="endereco.logradouro" class="{{ $campo }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`numero-${indice}`">Número</label>
                                <input :id="`numero-${indice}`" :name="`enderecos[${indice}][numero]`" x-model="endereco.numero" maxlength="20" class="{{ $campo }}">
                            </div>

                            <div class="md:col-span-3">
                                <label class="{{ $rotulo }}" :for="`bairro-${indice}`">Bairro</label>
                                <input :id="`bairro-${indice}`" :name="`enderecos[${indice}][bairro]`" x-model="endereco.bairro" maxlength="100" class="{{ $campo }}">
                            </div>
                            <div class="md:col-span-3">
                                <label class="{{ $rotulo }}" :for="`complemento-${indice}`">Complemento</label>
                                <input :id="`complemento-${indice}`" :name="`enderecos[${indice}][complemento]`" x-model="endereco.complemento" maxlength="100" class="{{ $campo }}">
                            </div>

                            <div class="md:col-span-4">
                                <label class="{{ $rotulo }}" :for="`cidade-${indice}`">Cidade</label>
                                <input :id="`cidade-${indice}`" :name="`enderecos[${indice}][cidade]`" x-model="endereco.cidade" maxlength="100" class="{{ $campo }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="{{ $rotulo }}" :for="`uf-${indice}`">Estado</label>
                                <input :id="`uf-${indice}`" :name="`enderecos[${indice}][uf]`" x-model="endereco.uf" maxlength="2" class="{{ $campo }} uppercase">
                            </div>

                            <div class="flex items-end gap-3 md:col-span-6">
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

                <button data-personalizavel="contatos.form.botao_adicionar_endereco" type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="incluir('enderecos')"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Adicionar endereço</button>
            </section>

            {{-- Outros dados do cadastro (documento, origem, responsável e demais campos) --}}
            <section data-personalizavel="contatos.form.bloco_outros_dados" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Outros dados</h2>
                <div class="grid gap-x-6 md:grid-cols-2">
                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="nome_fantasia" class="{{ $rotulo }}">Nome fantasia</label>
                        <input id="nome_fantasia" name="nome_fantasia" maxlength="255" value="{{ $valor('nome_fantasia') }}" class="{{ $campo }}">
                    </div>

                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="atividade_economica" class="{{ $rotulo }}">Atividade econômica</label>
                        <input id="atividade_economica" name="atividade_economica" maxlength="255" value="{{ $valor('atividade_economica') }}" class="{{ $campo }}">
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

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <label class="mt-4 flex items-center gap-2 text-base">
                    <input type="hidden" name="ativo" value="0">
                    <input type="checkbox" name="ativo" value="1" @checked((bool) $valor('ativo', $contato->ativo ?? true)) class="size-4 accent-acento-texto">
                    Ativo
                </label>
            </section>
        </div>

        {{-- Informações complementares --}}
        @php
            $meses = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
            $siimNao = [['sim', 'Sim'], ['nao', 'Não'], ['nao_sabe', 'Não sabe']];
        @endphp
        <div x-show="aba === 'complementares'" x-cloak class="space-y-6">
            {{-- Bloco 1 (pessoa física): nascimento, filiação, profissão, naturalidade, empresa e comentários --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="pessoaFisica">
                <div class="grid gap-x-6 md:grid-cols-2">
                    <div class="mb-4" x-data="dataDividida(@js($data('data_nascimento')))">
                        <span class="{{ $rotulo }}">Nascimento</span>
                        <div class="flex gap-2">
                            <select x-model="dia" aria-label="Dia do nascimento" class="{{ $campo }}">
                                <option value="">Dia</option>
                                @for ($d = 1; $d <= 31; $d++)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endfor
                            </select>
                            <select x-model="mes" aria-label="Mês do nascimento" class="{{ $campo }}">
                                <option value="">Mês</option>
                                @foreach ($meses as $numero => $nome)
                                    <option value="{{ $numero }}">{{ $nome }}</option>
                                @endforeach
                            </select>
                            <input x-model="ano" aria-label="Ano do nascimento" inputmode="numeric" maxlength="4" placeholder="Ano" class="{{ $campo }}">
                            <input type="hidden" name="data_nascimento" :value="valor">
                        </div>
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
                        <label for="naturalidade" class="{{ $rotulo }}">Naturalidade</label>
                        <input id="naturalidade" name="naturalidade" maxlength="100" value="{{ $valor('naturalidade') }}" placeholder="Cidade/UF" class="{{ $campo }}">
                    </div>

                    <div class="mb-4">
                        <label for="nacionalidade" class="{{ $rotulo }}">Nacionalidade</label>
                        <input id="nacionalidade" name="nacionalidade" maxlength="60" value="{{ $valor('nacionalidade') }}" class="{{ $campo }}">
                    </div>

                    <div class="mb-4">
                        <x-seletor-empresas :empresas="$contato->empresas" />
                    </div>

                    <div class="mb-4">
                        <label for="atividade_economica_pf" class="{{ $rotulo }}">Atividade econômica</label>
                        <input id="atividade_economica_pf" name="atividade_economica" maxlength="255" value="{{ $valor('atividade_economica') }}" class="{{ $campo }}">
                    </div>

                    <div class="mb-4 md:col-span-2">
                        <label for="observacoes" class="{{ $rotulo }}">Comentários</label>
                        <textarea id="observacoes" name="observacoes" rows="4" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('observacoes') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Pessoa jurídica: cargo do contato na empresa --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="! pessoaFisica">
                <div class="mb-4">
                    <label for="cargo" class="{{ $rotulo }}">Cargo</label>
                    <input id="cargo" name="cargo" maxlength="100" value="{{ $valor('cargo') }}" class="{{ $campo }}">
                </div>
            </section>

            {{-- Bloco 2: contas bancárias (conta corrente ou poupança, com a chave Pix) --}}
            <section data-personalizavel="contatos.form.bloco_contas_bancarias" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Contas bancárias</h2>

                <div class="mb-4">
                    <span class="{{ $rotulo }}">Tipo de conta</span>
                    <div class="flex gap-6 py-2 text-base">
                        <label class="flex items-center gap-2"><input type="radio" name="conta_tipo" value="corrente" @checked($valor('conta_tipo', $contato->conta_tipo) === 'corrente') class="accent-acento-texto"> Conta corrente</label>
                        <label class="flex items-center gap-2"><input type="radio" name="conta_tipo" value="poupanca" @checked($valor('conta_tipo', $contato->conta_tipo) === 'poupanca') class="accent-acento-texto"> Conta poupança</label>
                    </div>
                </div>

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
                        <label for="tipo_chave_pix" class="{{ $rotulo }}">Chave Pix: tipo</label>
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

            {{-- Bloco 3 (pessoa física): dados obituários, abertos ao marcar "Contato falecido?" --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="pessoaFisica">
                <div class="mb-4">
                    <span class="{{ $rotulo }}">Contato falecido?</span>
                    <div class="flex gap-6 py-2 text-base">
                        <label class="flex items-center gap-2"><input type="radio" :checked="falecido" @change="falecido = true" class="accent-acento-texto"> Sim</label>
                        <label class="flex items-center gap-2"><input type="radio" :checked="! falecido" @change="falecido = false" class="accent-acento-texto"> Não</label>
                    </div>
                    <input type="hidden" name="contato_falecido" :value="falecido ? 1 : 0">
                </div>

                <div x-show="falecido" x-cloak class="space-y-4 border-t border-borda pt-4">
                    <h2 class="font-semibold text-titulo">Dados obituários</h2>
                    <p class="text-base text-texto-secundario">O contato continua nos registros. Ao informar a data, os responsáveis pelos casos, processos e tarefas ligados a ele são avisados.</p>

                    <div class="grid gap-x-6 md:grid-cols-2">
                        <div class="mb-4" x-data="dataDividida(@js($data('data_obito')))">
                            <span class="{{ $rotulo }}">Data do óbito</span>
                            <div class="flex gap-2">
                                <select x-model="dia" aria-label="Dia do óbito" class="{{ $campo }}">
                                    <option value="">Dia</option>
                                    @for ($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}">{{ $d }}</option>
                                    @endfor
                                </select>
                                <select x-model="mes" aria-label="Mês do óbito" class="{{ $campo }}">
                                    <option value="">Mês</option>
                                    @foreach ($meses as $numero => $nome)
                                        <option value="{{ $numero }}">{{ $nome }}</option>
                                    @endforeach
                                </select>
                                <input x-model="ano" aria-label="Ano do óbito" inputmode="numeric" maxlength="4" placeholder="Ano" class="{{ $campo }}">
                                <input type="hidden" name="data_obito" :value="valor">
                            </div>
                            @error('data_obito') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="local_obito" class="{{ $rotulo }}">Local do óbito</label>
                            <input id="local_obito" name="local_obito" maxlength="255" value="{{ $valor('local_obito') }}" class="{{ $campo }}">
                        </div>

                        <div class="mb-4 md:col-span-2">
                            <label for="cartorio_obito" class="{{ $rotulo }}">Cartório de registro do óbito</label>
                            <input id="cartorio_obito" name="cartorio_obito" maxlength="255" value="{{ $valor('cartorio_obito') }}" class="{{ $campo }}">
                        </div>

                        <div class="mb-4 md:col-span-2">
                            <span class="{{ $rotulo }}">Livro de registro do óbito</span>
                            <div class="grid gap-3 md:grid-cols-3">
                                <input aria-label="Livro" name="livro_obito" maxlength="30" value="{{ $valor('livro_obito') }}" placeholder="Livro" class="{{ $campo }}">
                                <input aria-label="Página" name="pagina_obito" maxlength="30" value="{{ $valor('pagina_obito') }}" placeholder="Página" class="{{ $campo }}">
                                <input aria-label="Número do termo" name="termo_obito" maxlength="30" value="{{ $valor('termo_obito') }}" placeholder="Número do termo" class="{{ $campo }}">
                            </div>
                        </div>

                        <div class="mb-4">
                            <span class="{{ $rotulo }}">Deixou testamento?</span>
                            <div class="flex gap-6 py-2 text-base">
                                @foreach ($siimNao as [$valorOpcao, $rotuloOpcao])
                                    <label class="flex items-center gap-2"><input type="radio" name="testamento" value="{{ $valorOpcao }}" @checked($valor('testamento', $contato->testamento) === $valorOpcao) class="accent-acento-texto"> {{ $rotuloOpcao }}</label>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-4">
                            <span class="{{ $rotulo }}">Deixou bens a inventariar?</span>
                            <div class="flex gap-6 py-2 text-base">
                                @foreach ($siimNao as [$valorOpcao, $rotuloOpcao])
                                    <label class="flex items-center gap-2"><input type="radio" name="bens_inventariar" value="{{ $valorOpcao }}" @checked($valor('bens_inventariar', $contato->bens_inventariar) === $valorOpcao) class="accent-acento-texto"> {{ $rotuloOpcao }}</label>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-4 md:col-span-2">
                            <label for="descricao_bens" class="{{ $rotulo }}">Breve descrição dos bens</label>
                            <textarea id="descricao_bens" name="descricao_bens" rows="3" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('descricao_bens') }}</textarea>
                        </div>

                        <div class="mb-4">
                            <label for="inventariante_nome" class="{{ $rotulo }}">Nome do inventariante</label>
                            <input id="inventariante_nome" name="inventariante_nome" maxlength="255" value="{{ $valor('inventariante_nome') }}" class="{{ $campo }}">
                        </div>

                        <div class="mb-4">
                            <label for="inventariante_contato" class="{{ $rotulo }}">Contato do inventariante</label>
                            <input id="inventariante_contato" name="inventariante_contato" maxlength="255" value="{{ $valor('inventariante_contato') }}" placeholder="Telefone ou e-mail" class="{{ $campo }}">
                        </div>

                        <div class="mb-4 md:col-span-2" x-data="{ herdeiros: @js(old('herdeiros', $contato->herdeiros ?? [])) }">
                            <span class="{{ $rotulo }}">Herdeiros conhecidos</span>
                            <template x-for="(herdeiro, indice) in herdeiros" :key="indice">
                                <div class="mb-3 flex flex-wrap items-end gap-3">
                                    <div class="min-w-64 flex-1">
                                        <label class="{{ $rotulo }}" :for="`herdeiro-nome-${indice}`">Nome</label>
                                        <input :id="`herdeiro-nome-${indice}`" :name="`herdeiros[${indice}][nome]`" x-model="herdeiro.nome" maxlength="255" class="{{ $campo }}">
                                    </div>
                                    <div class="w-56">
                                        <label class="{{ $rotulo }}" :for="`herdeiro-parentesco-${indice}`">Grau de parentesco</label>
                                        <input :id="`herdeiro-parentesco-${indice}`" :name="`herdeiros[${indice}][parentesco]`" x-model="herdeiro.parentesco" maxlength="60" placeholder="Ex.: filho(a)" class="{{ $campo }}">
                                    </div>
                                    <button type="button" class="rounded-pill px-3 py-2 text-base text-red-700 hover:bg-red-50" @click="herdeiros.splice(indice, 1)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
                                </div>
                            </template>
                            <button data-personalizavel="contatos.form.botao_adicionar_herdeiro" type="button" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-acento-forte hover:bg-acento-suave" @click="herdeiros.push({ nome: '', parentesco: '' })"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Adicionar herdeiro</button>
                        </div>

                        <div class="md:col-span-2">
                            <x-seletor-contato nome="responsavel_espolio_id" rotulo="Responsável pelo espólio" :contato="$contato->responsavelEspolio" tipo="pf" />

                            <div class="mb-4">
                                <label for="responsavel_espolio_nome" class="{{ $rotulo }}">Ou cadastre um novo contato como responsável</label>
                                <input id="responsavel_espolio_nome" name="responsavel_espolio_nome" maxlength="255" value="{{ old('responsavel_espolio_nome') }}" placeholder="Nome completo" class="{{ $campo }}">
                                <p class="mt-1 text-base text-texto-secundario">Cria o contato só com o nome. Complete o cadastro dele depois.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Documentação: pessoa física na ordem da ficha; pessoa jurídica com CNPJ --}}
        <div x-show="aba === 'documentacao'" x-cloak>
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="grid gap-x-6 md:grid-cols-2">
                    {{-- 1: CPF (ou CNPJ), RG e órgão emissor --}}
                    <div class="mb-4">
                        <label for="cpf_cnpj" class="{{ $rotulo }}" x-text="pessoaFisica ? 'CPF' : 'CNPJ'">CPF</label>
                        <input id="cpf_cnpj" name="cpf_cnpj" value="{{ $valor('cpf_cnpj') }}" x-mascara="cpf-cnpj" :data-tipo="tipo" inputmode="numeric" class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario">Não é obrigatório, mas não pode repetir. Sem ele, os administradores recebem um aviso para completar.</p>
                        @error('cpf_cnpj') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="rg" class="{{ $rotulo }}">RG</label>
                        <input id="rg" name="rg" maxlength="20" value="{{ $valor('rg') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="rg_orgao_emissor" class="{{ $rotulo }}">Órgão emissor</label>
                        <input id="rg_orgao_emissor" name="rg_orgao_emissor" maxlength="30" value="{{ $valor('rg_orgao_emissor') }}" placeholder="Ex.: Detran/RJ" class="{{ $campo }}">
                    </div>

                    {{-- Pessoa jurídica: inscrições e optante pelo Simples Nacional --}}
                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="inscricao_estadual" class="{{ $rotulo }}">Inscrição estadual</label>
                        <input id="inscricao_estadual" name="inscricao_estadual" maxlength="40" value="{{ $valor('inscricao_estadual') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4" x-show="! pessoaFisica">
                        <label for="inscricao_municipal" class="{{ $rotulo }}">Inscrição municipal</label>
                        <input id="inscricao_municipal" name="inscricao_municipal" maxlength="40" value="{{ $valor('inscricao_municipal') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4" x-show="! pessoaFisica">
                        <span class="{{ $rotulo }}">Optante pelo Simples Nacional?</span>
                        <div class="flex gap-6 py-2 text-base">
                            <label class="flex items-center gap-2"><input type="radio" name="optante_simples" value="sim" @checked($valor('optante_simples', $contato->optante_simples) === 'sim') class="accent-acento-texto"> Sim</label>
                            <label class="flex items-center gap-2"><input type="radio" name="optante_simples" value="nao" @checked($valor('optante_simples', $contato->optante_simples) === 'nao') class="accent-acento-texto"> Não</label>
                        </div>
                    </div>

                    {{-- 2: CTPS e PIS --}}
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="ctps" class="{{ $rotulo }}">CTPS</label>
                        <input id="ctps" name="ctps" maxlength="30" value="{{ $valor('ctps') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="pis" class="{{ $rotulo }}">PIS</label>
                        <input id="pis" name="pis" value="{{ $valor('pis') }}" x-mascara="digitos:11" inputmode="numeric" class="{{ $campo }}">
                        @error('pis') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    {{-- 3: título de eleitor e CNH --}}
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="titulo_eleitor" class="{{ $rotulo }}">Título de eleitor</label>
                        <input id="titulo_eleitor" name="titulo_eleitor" value="{{ $valor('titulo_eleitor') }}" x-mascara="digitos:12" inputmode="numeric" class="{{ $campo }}">
                        @error('titulo_eleitor') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="cnh" class="{{ $rotulo }}">CNH</label>
                        <input id="cnh" name="cnh" value="{{ $valor('cnh') }}" x-mascara="digitos:11" inputmode="numeric" class="{{ $campo }}">
                        @error('cnh') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    </div>

                    {{-- 4: passaporte e certificado de reservista --}}
                    <div class="mb-4" x-show="pessoaFisica">
                        <label for="passaporte" class="{{ $rotulo }}">Passaporte</label>
                        <input id="passaporte" name="passaporte" maxlength="20" value="{{ $valor('passaporte') }}" class="{{ $campo }}">
                    </div>
                    <div class="mb-4" x-show="pessoaFisica">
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
            <a data-personalizavel="contatos.form.botao_cancelar" href="{{ $editando ? route('contatos.show', $contato) : route('contatos.index') }}" class="rounded-pill px-4 py-2 text-base text-acento-forte hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
