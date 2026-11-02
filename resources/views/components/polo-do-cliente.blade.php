{{-- Polo do cliente no processo ou caso: define quem é parte contrária (D-17a). --}}
<div class="mb-4">
    <label for="polo_cliente" class="mb-1 block text-base font-medium">Polo do cliente</label>
    <select id="polo_cliente" name="polo_cliente" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        <option value="">Ainda não definido</option>
        <option value="ativo" @selected(old('polo_cliente') === 'ativo')>Ativo (autor, requerente, exequente…)</option>
        <option value="passivo" @selected(old('polo_cliente') === 'passivo')>Passivo (réu, requerido, executado…)</option>
    </select>
    <p class="mt-1 text-base text-texto-secundario">Quem estiver no polo oposto conta como parte contrária no alerta de conflito.</p>
</div>
