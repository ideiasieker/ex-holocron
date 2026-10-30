@props(['nome', 'rotulo', 'tipo' => 'text'])

<div class="mb-4">
    <label for="{{ $nome }}" class="mb-1 block text-sm font-medium">{{ $rotulo }}</label>
    <input
        id="{{ $nome }}"
        name="{{ $nome }}"
        type="{{ $tipo }}"
        @if ($tipo !== 'password') value="{{ old($nome, $attributes->get('value')) }}" @endif
        {{ $attributes->except('value')->merge(['class' => 'block w-full rounded-[9px] bg-neutral-100 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-[#8A8444]']) }}
    >
    @error($nome)
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
