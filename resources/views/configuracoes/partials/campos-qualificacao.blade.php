<label class="flex items-center gap-2 pb-2 text-base">
    <input type="checkbox" name="representa_cliente" value="1" @checked($qualificacao?->representa_cliente) class="size-4 accent-acento-texto">
    Torna o contato Cliente
</label>

<label class="flex items-center gap-2 pb-2 text-base">
    <input type="checkbox" name="parte_contraria" value="1" @checked($qualificacao?->parte_contraria) class="size-4 accent-acento-texto">
    Sempre parte contrária, sem polo
</label>
