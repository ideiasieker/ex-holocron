<x-layouts.app :titulo="$modelo->exists ? 'Editar modelo' : 'Novo modelo'" sem-titulo>
    @php($acao = $modelo->exists ? route('mensagens.modelos.update', $modelo) : route('mensagens.modelos.store'))
    <form method="POST" action="{{ $acao }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        @if ($modelo->exists) @method('PUT') @endif

        <div>
            <label for="nome" class="mb-1 block text-base font-medium">Nome</label>
            <input id="nome" name="nome" value="{{ old('nome', $modelo->nome) }}" required maxlength="120" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>
        <div>
            <label for="assunto" class="mb-1 block text-base font-medium">Assunto</label>
            <input id="assunto" name="assunto" value="{{ old('assunto', $modelo->assunto) }}" maxlength="255" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>
        <div>
            <span class="mb-1 block text-base font-medium">Texto</span>
            <input id="corpo" type="hidden" name="corpo" value="{{ old('corpo', $modelo->corpo) }}">
            <trix-editor input="corpo" class="trix-content min-h-48 rounded-card bg-areia-clara px-3 py-2 text-base"></trix-editor>
        </div>
        <label class="flex items-center gap-2 text-base">
            <input type="checkbox" name="ativo" value="1" @checked(old('ativo', $modelo->ativo)) class="accent-acento-forte"> Ativo
        </label>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-5 py-2 font-semibold text-titulo hover:bg-acento-texto">Salvar</button>
            <a href="{{ route('mensagens.modelos.index') }}" class="text-base text-acento-forte hover:underline">Voltar</a>
        </div>
    </form>
</x-layouts.app>
