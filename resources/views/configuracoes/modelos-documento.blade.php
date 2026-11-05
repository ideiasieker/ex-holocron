<x-layouts.app titulo="Modelos de documento">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <p class="mb-6 text-base text-texto-secundario">
        Os modelos são arquivos Word guardados na pasta de modelos do OneDrive. Edite-os no Word Online e use os campos entre chaves, como
        <span class="font-mono">{{ '${cliente.nome}' }}</span>. Ao gerar um contrato, o sistema preenche os campos com os dados do cadastro e da proposta.
    </p>

    @if (! $pastaConfigurada)
        <p class="mb-6 rounded-card bg-amber-100 px-4 py-3 text-base text-amber-900" role="alert">
            Escolha a pasta de modelos do OneDrive em Integrações antes de enviar um modelo.
        </p>
    @endif

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <section data-personalizavel="configuracoes.modelos_documento.bloco_modelos_cadastrados" class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
            <h2 class="mb-4 font-semibold text-titulo">Modelos cadastrados</h2>
            <ul class="space-y-2 text-base">
                @forelse ($modelos as $modelo)
                    <li class="flex flex-wrap items-center gap-3 rounded-card bg-areia-clara p-3">
                        <span class="flex-1 font-medium text-titulo">{{ $modelo->nome }}</span>
                        <span class="text-texto-secundario">{{ $modelo->tipo === 'procuracao' ? 'Procuração' : 'Contrato' }}</span>
                        <span class="text-base text-texto-secundario">{{ $modelo->nome_arquivo }}</span>
                        <form method="POST" action="{{ route('configuracoes.modelos-documento.alternar', $modelo) }}">
                            @csrf
                            <button type="submit" class="rounded-pill px-3 py-1 text-base font-medium {{ $modelo->ativo ? 'bg-acento-suave text-acento-forte' : 'bg-superficie text-texto-secundario' }}">
                                {{ $modelo->ativo ? 'Ativo' : 'Inativo' }}
                            </button>
                        </form>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum modelo cadastrado.</li>
                @endforelse
            </ul>

            <form method="POST" action="{{ route('configuracoes.modelos-documento.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-4 md:grid-cols-2">
                @csrf
                @if ($errors->any())
                    <p class="md:col-span-2 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
                @endif
                <div>
                    <label for="nome" class="mb-1 block text-base font-medium">Nome do modelo</label>
                    <input id="nome" name="nome" required maxlength="120" value="{{ old('nome') }}" class="{{ $campo }}">
                </div>
                <div>
                    <label for="tipo" class="mb-1 block text-base font-medium">Tipo</label>
                    <select id="tipo" name="tipo" required class="{{ $campo }}">
                        <option value="contrato" @selected(old('tipo') === 'contrato')>Contrato</option>
                        <option value="procuracao" @selected(old('tipo') === 'procuracao')>Procuração</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="arquivo" class="mb-1 block text-base font-medium">Arquivo Word (.docx, até 4 MB)</label>
                    <input id="arquivo" name="arquivo" type="file" accept=".docx" required class="block w-full text-base">
                </div>
                <div class="flex justify-end md:col-span-2">
                    <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Enviar modelo</button>
                </div>
            </form>
        </section>

        <section data-personalizavel="configuracoes.modelos_documento.bloco_campos_disponiveis" class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Campos disponíveis</h2>
            @php
                $rotulosGrupos = ['escritorio' => 'Escritório', 'cliente' => 'Cliente', 'processo' => 'Processo', 'caso' => 'Caso', 'contrato' => 'Contrato', 'data' => 'Data'];
                $grupos = collect($campos)->groupBy(fn ($descricao, $campoTag) => explode('.', $campoTag)[0]);
            @endphp
            @foreach ($grupos as $grupo => $itensDoGrupo)
                <h3 class="mb-2 mt-4 text-base font-medium uppercase tracking-wide text-texto-secundario first:mt-0">{{ $rotulosGrupos[$grupo] ?? ucfirst($grupo) }}</h3>
                <ul class="space-y-2 text-base">
                    @foreach ($itensDoGrupo as $campoTag => $descricao)
                        <li>
                            <span class="block font-mono text-base text-acento-forte">{{ '${'.$campoTag.'}' }}</span>
                            <span class="text-texto-secundario">{{ $descricao }}</span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
            <ul class="mt-4 space-y-2 text-base">
                <li>
                    <span class="block font-mono text-base text-acento-forte">{{ '${parc_numero}' }} · {{ '${parc_descricao}' }} · {{ '${parc_valor}' }}</span>
                    <span class="text-texto-secundario">Linha da tabela de pagamento (repetida para cada parcela)</span>
                </li>
            </ul>
        </section>
    </div>
</x-layouts.app>
