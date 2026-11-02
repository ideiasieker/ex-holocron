{{-- Polo de uma parte já vinculada. Quem edita troca na hora; os demais só veem. --}}
@props(['acao', 'polo' => null, 'pode' => false])

@if ($pode)
    <form method="POST" action="{{ $acao }}">
        @csrf
        @method('PATCH')
        <select name="polo" onchange="this.form.submit()" aria-label="Polo" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
            <option value="">Sem polo</option>
            @foreach (\App\Enums\Polo::cases() as $opcao)
                <option value="{{ $opcao->value }}" @selected($polo === $opcao->value)>Polo {{ mb_strtolower($opcao->rotulo()) }}</option>
            @endforeach
        </select>
    </form>
@elseif ($polo)
    <span class="text-texto-secundario">Polo {{ \App\Enums\Polo::tryFrom($polo)?->rotulo() }}</span>
@endif
