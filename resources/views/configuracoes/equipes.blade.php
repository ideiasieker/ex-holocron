<x-layouts.app titulo="Equipes">
    @include('configuracoes.partials.abas-sistema')

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <p class="mb-4 text-base text-texto-secundario">Equipes servem para o acesso "por equipe" de casos e processos e para os filtros da Agenda.</p>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ([...$equipes, null] as $equipe)
            <form method="POST" action="{{ $equipe ? route('configuracoes.equipes.atualizar', $equipe) : route('configuracoes.equipes.salvar') }}" class="space-y-3 rounded-card bg-superficie p-6 shadow-suave">
                @csrf
                @if ($equipe) @method('PUT') @endif
                <div class="flex items-center gap-3">
                    <input name="nome" value="{{ $equipe?->nome }}" required maxlength="120" placeholder="Nova equipe" aria-label="Nome da equipe" class="flex-1 rounded-pill bg-areia-clara px-3 py-2 text-base font-medium outline-none">
                    <label class="flex items-center gap-1 text-base"><input type="checkbox" name="ativo" value="1" @checked($equipe?->ativo ?? true) class="accent-acento-forte"> Ativa</label>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-base">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-1"><input type="checkbox" name="usuarios[]" value="{{ $usuario->id }}" @checked($equipe?->usuarios->contains($usuario->id)) class="accent-acento-forte"> {{ $usuario->name }}</label>
                    @endforeach
                </div>
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $equipe ? 'Salvar' : 'Criar equipe' }}</button>
            </form>
        @endforeach
    </div>
</x-layouts.app>
