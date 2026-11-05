@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app titulo="Feriados e dias sem expediente">
    @include('configuracoes.partials.abas-sistema')

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-3 flex items-center gap-3">
                <a href="{{ route('configuracoes.feriados', ['ano' => $ano - 1]) }}" class="rounded-pill px-2 hover:bg-acento-suave" aria-label="Ano anterior">‹</a>
                <h2 class="font-semibold text-titulo">{{ $ano }}</h2>
                <a href="{{ route('configuracoes.feriados', ['ano' => $ano + 1]) }}" class="rounded-pill px-2 hover:bg-acento-suave" aria-label="Próximo ano">›</a>
            </div>
            <ul class="space-y-1 text-base">
                @forelse ($feriados as $feriado)
                    <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-1 hover:bg-areia-clara">
                        <span class="w-24 text-texto-secundario">{{ $feriado->data->format('d/m/Y') }}</span>
                        <span class="flex-1">{{ $feriado->descricao }}</span>
                        <span class="text-base text-texto-secundario">{{ $feriado->tipo->rotulo() }} · {{ $feriado->abrangencia->rotulo() }}{{ $feriado->uf ? ' '.$feriado->uf : '' }}{{ $feriado->municipio ? ' · '.$feriado->municipio : '' }}{{ $feriado->tribunal ? ' · '.$feriado->tribunal : '' }}</span>
                        <form method="POST" action="{{ route('configuracoes.feriados.excluir', $feriado) }}" onsubmit="return confirm('Remover este dia?')">@csrf @method('DELETE')<button class="text-base text-red-700 hover:underline"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button></form>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum dia cadastrado em {{ $ano }}.</li>
                @endforelse
            </ul>
        </section>

        <form method="POST" action="{{ route('configuracoes.feriados.salvar') }}" class="space-y-3 rounded-card bg-superficie p-6 shadow-suave" x-data="{ abrangencia: @js(old('abrangencia', 'nacional')) }">
            @csrf
            <h2 class="font-semibold text-titulo">Novo dia</h2>
            <input type="date" name="data" value="{{ old('data') }}" required aria-label="Data" class="{{ $campo }}">
            <input name="descricao" value="{{ old('descricao') }}" required maxlength="255" placeholder="Descrição" aria-label="Descrição" class="{{ $campo }}">
            <select name="tipo" aria-label="Tipo" class="{{ $campo }}">@foreach (\App\Enums\TipoDiaSemExpediente::cases() as $tipo)<option value="{{ $tipo->value }}">{{ $tipo->rotulo() }}</option>@endforeach</select>
            <select name="abrangencia" x-model="abrangencia" aria-label="Abrangência" class="{{ $campo }}">@foreach (\App\Enums\AbrangenciaFeriado::cases() as $abrangencia)<option value="{{ $abrangencia->value }}">{{ $abrangencia->rotulo() }}</option>@endforeach</select>
            <input name="uf" maxlength="2" placeholder="UF" aria-label="UF" x-show="abrangencia === 'estadual' || abrangencia === 'municipal'" class="{{ $campo }} uppercase">
            <input name="municipio" maxlength="120" placeholder="Município" aria-label="Município" x-show="abrangencia === 'municipal'" class="{{ $campo }}">
            <input name="tribunal" maxlength="60" placeholder="Tribunal (ex.: TJSP)" aria-label="Tribunal" x-show="abrangencia === 'tribunal'" class="{{ $campo }}">
            <input name="ato_normativo" maxlength="255" placeholder="Ato normativo (opcional)" aria-label="Ato normativo" class="{{ $campo }}">
            <button data-personalizavel="configuracoes.feriados.botao_cadastrar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Cadastrar</button>
        </form>
    </div>
</x-layouts.app>
