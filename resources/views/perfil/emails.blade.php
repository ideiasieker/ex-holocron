<x-layouts.app titulo="Meus e-mails">
    @php $campo = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <p class="mb-6 max-w-3xl text-sm text-texto-secundario">
        Seu e-mail de acesso é o da sua conta. Você pode cadastrar outros e-mails pessoais. Os que estiverem com
        <strong>receber cópia</strong> recebem uma cópia das suas notificações do Holocron.
    </p>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-sm text-acento-forte" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Acesso</h2>
        <p class="text-sm">{{ auth()->user()->email }}</p>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">E-mails pessoais</h2>
        <ul class="space-y-2 text-sm">
            @forelse ($emails as $item)
                <li class="flex flex-wrap items-center gap-3 rounded-card bg-areia-clara p-3">
                    <span class="flex-1 font-medium">{{ $item->email }}</span>
                    <form method="POST" action="{{ route('perfil.emails.copia', $item) }}">
                        @csrf
                        <button type="submit" class="rounded-pill px-3 py-1 text-xs font-medium {{ $item->receber_copia ? 'bg-acento-suave text-acento-forte' : 'bg-superficie text-texto-secundario' }}">
                            {{ $item->receber_copia ? 'Recebe cópia' : 'Sem cópia' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('perfil.emails.excluir', $item) }}" class="flex items-center gap-2">
                        @csrf
                        <input name="motivo" required maxlength="500" placeholder="Motivo" aria-label="Motivo da exclusão" class="{{ $campo }}">
                        <button type="submit" class="rounded-pill px-3 py-1 text-xs text-texto-secundario hover:bg-superficie">Remover</button>
                    </form>
                </li>
            @empty
                <li class="text-texto-secundario">Nenhum e-mail pessoal cadastrado.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Novo e-mail pessoal</h2>
        <form method="POST" action="{{ route('perfil.emails.store') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm">
                <span class="mb-1 block font-medium">Endereço</span>
                <input name="email" type="email" required class="{{ $campo }}">
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="receber_copia" value="1" checked class="accent-acento-forte"> Receber cópia das notificações</label>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Cadastrar</button>
        </form>
    </section>
</x-layouts.app>
