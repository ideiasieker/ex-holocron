<x-layouts.app titulo="Meus e-mails">
    @php $campo = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp


    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">E-mail de acesso</h2>
        <p class="mb-3 text-base">{{ auth()->user()->email }}</p>
        <p class="text-base text-texto-secundario">Usado para entrar no Holocron e recuperar a senha.</p>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Principal de comunicações</h2>
        <p class="mb-3 text-base">Resumos da manhã e do fim do dia vão para: <strong>{{ auth()->user()->emailDeComunicacao() }}</strong></p>
        @if ($emails->contains('tipo', \App\Models\UsuarioEmail::TIPO_COMUNICACAO))
            <form method="POST" action="{{ route('perfil.emails.comunicacao.limpar') }}">
                @csrf
                <button type="submit" class="rounded-pill px-3 py-1 text-base text-texto-secundario hover:bg-areia-clara">Usar o e-mail de acesso</button>
            </form>
        @endif
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">E-mails pessoais</h2>
        <ul class="space-y-2 text-base">
            @forelse ($emails as $item)
                <li class="flex flex-wrap items-center gap-3 rounded-card bg-areia-clara p-3">
                    <span class="flex-1 font-medium">{{ $item->email }}</span>
                    @if ($item->tipo === \App\Models\UsuarioEmail::TIPO_COMUNICACAO)
                        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base text-titulo">Principal de comunicações</span>
                    @else
                        <form method="POST" action="{{ route('perfil.emails.comunicacao', $item) }}">
                            @csrf
                            <button type="submit" class="rounded-pill px-3 py-1 text-base font-medium text-texto-secundario hover:bg-superficie">Usar como principal</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('perfil.emails.copia', $item) }}">
                        @csrf
                        <button type="submit" class="rounded-pill px-3 py-1 text-base font-medium {{ $item->receber_copia ? 'bg-acento-suave text-titulo' : 'bg-superficie text-texto-secundario' }}">
                            {{ $item->receber_copia ? 'Recebe cópia' : 'Sem cópia' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('perfil.emails.excluir', $item) }}" class="flex items-center gap-2">
                        @csrf
                        <input name="motivo" required maxlength="500" placeholder="Motivo" aria-label="Motivo da exclusão" class="{{ $campo }}">
                        <button type="submit" class="rounded-pill px-3 py-1 text-base text-texto-secundario hover:bg-superficie"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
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
            <label class="text-base">
                <span class="mb-1 block font-medium">Endereço</span>
                <input name="email" type="email" required class="{{ $campo }}">
            </label>
            <label class="flex items-center gap-2 text-base"><input type="checkbox" name="receber_copia" value="1" checked class="accent-acento-forte"> Receber cópia das notificações</label>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Cadastrar</button>
        </form>
    </section>
</x-layouts.app>
