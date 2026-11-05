@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app titulo="Fluxos de tarefas">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="mb-4 flex flex-wrap gap-2 text-base">
        <a href="{{ route('configuracoes.fluxos') }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium' => ! $grupo])>Todos</a>
        @foreach (\App\Enums\GrupoWorkflow::cases() as $opcao)
            <a href="{{ route('configuracoes.fluxos', ['grupo' => $opcao->value]) }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium' => $grupo === $opcao])>{{ $opcao->rotulo() }}</a>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <p class="mb-3 text-base text-texto-secundario">Quando o gatilho acontece, o worker da fila executa as ações (D10). IA pode sugerir, mas não cria prazo sozinha (D15).</p>
            <ul class="space-y-2 text-base">
                @forelse ($regras as $regra)
                    <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span @class(['flex-1 font-medium', 'text-texto-suave' => ! $regra->ativo])>{{ $regra->nome }}</span>
                        <span class="text-base text-texto-secundario">{{ $regra->grupo->rotulo() }} · {{ $regra->gatilho->rotulo() }} → {{ $regra->acoes->map(fn ($acao) => $acao->tipo->rotulo())->implode(', ') }}</span>
                        <form method="POST" action="{{ route('configuracoes.fluxos.alternar', $regra) }}">@csrf<button class="text-base text-acento-forte hover:underline">{{ $regra->ativo ? 'Desligar' : 'Religar' }}</button></form>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum fluxo cadastrado.</li>
                @endforelse
            </ul>
        </section>

        <form method="POST" action="{{ route('configuracoes.fluxos.salvar') }}" class="space-y-3 rounded-card bg-superficie p-6 shadow-suave" x-data="{ tipo: @js(old('tipo', 'criar_tarefa')) }">
            @csrf
            <h2 class="font-semibold text-titulo">Novo fluxo</h2>
            <input name="nome" value="{{ old('nome') }}" required maxlength="255" placeholder="Nome (ex.: Conferir documentos do novo cliente)" aria-label="Nome" class="{{ $campo }}">
            <select name="grupo" aria-label="Grupo" class="{{ $campo }}">@foreach (\App\Enums\GrupoWorkflow::cases() as $opcao)<option value="{{ $opcao->value }}" @selected($grupo === $opcao)>{{ $opcao->rotulo() }}</option>@endforeach</select>
            <label class="block text-base text-texto-secundario">Quando
                <select name="gatilho" class="{{ $campo }} mt-1">@foreach (\App\Enums\GatilhoWorkflow::cases() as $gatilho)<option value="{{ $gatilho->value }}">{{ $gatilho->rotulo() }}</option>@endforeach</select>
            </label>
            <label class="block text-base text-texto-secundario">Fazer
                <select name="tipo" x-model="tipo" class="{{ $campo }} mt-1">
                    <option value="criar_tarefa">Criar tarefa</option>
                    <option value="notificar">Notificar</option>
                </select>
            </label>
            <div x-show="tipo === 'criar_tarefa'" class="space-y-3">
                <input name="descricao" value="{{ old('descricao') }}" maxlength="255" placeholder="Descrição da tarefa" aria-label="Descrição da tarefa" class="{{ $campo }}">
                <input name="dias" type="number" min="0" max="365" value="{{ old('dias', 0) }}" aria-label="Dias para a data da tarefa" class="{{ $campo }}">
                <p class="text-base text-texto-secundario">Dias depois do gatilho para a data da tarefa.</p>
            </div>
            <input name="mensagem" x-show="tipo === 'notificar'" value="{{ old('mensagem') }}" maxlength="500" placeholder="Mensagem do aviso" aria-label="Mensagem" class="{{ $campo }}">
            <button data-personalizavel="configuracoes.fluxos.botao_criar_fluxo" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Criar fluxo</button>
        </form>
    </div>
</x-layouts.app>
