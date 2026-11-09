<x-layouts.app titulo="Escritório">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <p class="mb-4 text-base"><a href="{{ route('configuracoes.testemunhas.index') }}" class="font-medium text-titulo hover:underline">Testemunhas e assinaturas →</a></p>

    <form method="POST" action="{{ route('configuracoes.escritorio.salvar') }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <p class="text-base text-texto-secundario">Estes dados entram nos modelos de documento como campos do grupo Escritório (por exemplo, ${escritorio.nome}).</p>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-base"><span class="mb-1 block font-medium">Nome do escritório</span>
                <input name="nome" value="{{ old('nome', $dados->nome) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Endereço</span>
                <input name="endereco" value="{{ old('endereco', $dados->endereco) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Telefone</span>
                <input name="telefone" value="{{ old('telefone', $dados->telefone) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">E-mail</span>
                <input name="email" type="email" value="{{ old('email', $dados->email) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">OAB do escritório</span>
                <input name="oab" value="{{ old('oab', $dados->oab) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Advogado responsável</span>
                <input name="advogado_responsavel" value="{{ old('advogado_responsavel', $dados->advogado_responsavel) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Banco</span>
                <input name="banco" value="{{ old('banco', $dados->banco) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Chave Pix</span>
                <input name="pix" value="{{ old('pix', $dados->pix) }}" class="{{ $campo }}"></label>
        </div>
        <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
    </form>
</x-layouts.app>
