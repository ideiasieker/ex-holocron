@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app titulo="Nova mensagem">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('mensagens.store') }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <fieldset>
            <legend class="mb-2 text-base font-medium">Para</legend>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-base">
                @foreach ($usuarios as $usuario)
                    <label class="flex items-center gap-1"><input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, old('destinatarios', []))) class="accent-acento-forte"> {{ $usuario->name }}</label>
                @endforeach
            </div>
        </fieldset>
        <div><label for="assunto" class="mb-1 block text-base font-medium">Assunto</label><input id="assunto" name="assunto" value="{{ old('assunto') }}" required maxlength="255" class="{{ $campo }}"></div>
        <div><label for="corpo" class="mb-1 block text-base font-medium">Mensagem</label><textarea id="corpo" name="corpo" rows="8" required maxlength="20000" class="{{ $campo }} rounded-card">{{ old('corpo') }}</textarea></div>
        <x-seletor-contato nome="processo_id" rotulo="Processo (opcional)" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
        <x-anexos-onedrive />
    <button data-personalizavel="mensagens.form.botao_enviar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="enviar" pequeno class="inline align-[-0.15em]" /> Enviar</button>
    </form>
</x-layouts.app>
