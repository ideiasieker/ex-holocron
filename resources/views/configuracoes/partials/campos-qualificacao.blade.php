<div>
    <label class="mb-1 block text-base font-medium" for="polo-{{ $qualificacao?->id ?? 'novo' }}">Polo</label>
    <select id="polo-{{ $qualificacao?->id ?? 'novo' }}" name="polo" class="block rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        <option value="">Não definido</option>
        @foreach ($polos as $polo)
            <option value="{{ $polo->value }}" @selected($qualificacao?->polo === $polo)>{{ $polo->rotulo() }}</option>
        @endforeach
    </select>
</div>

<label class="flex items-center gap-2 pb-2 text-base">
    <input type="checkbox" name="representa_cliente" value="1" @checked($qualificacao?->representa_cliente) class="size-4 accent-acento-texto">
    Torna o contato Cliente
</label>

<label class="flex items-center gap-2 pb-2 text-base">
    <input type="checkbox" name="parte_contraria" value="1" @checked($qualificacao?->parte_contraria) class="size-4 accent-acento-texto">
    Sempre parte contrária, sem polo
</label>
