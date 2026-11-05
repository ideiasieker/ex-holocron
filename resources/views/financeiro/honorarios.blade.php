@php $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.'); @endphp

<x-layouts.app titulo="Honorários" sem-titulo>
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- Faturamento de honorários do mês atual: total e por caixa. --}}
    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Faturamento mensal total do escritório</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpisMes['total']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Caixa Djuric Advocacia</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpisMes['djuric']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Caixa Criminal</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpisMes['criminal']) }}</p>
        </div>
    </div>

    @if ($veTudo && $aPagarPorUsuario->isNotEmpty())
        {{-- Valor a pagar por usuário: só quem tem valor a receber. --}}
        <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
            <h2 class="mb-3 font-semibold text-titulo">Valor a pagar por usuário</h2>
            <ul class="divide-y divide-borda text-base">
                @foreach ($aPagarPorUsuario as $linha)
                    <li class="flex justify-between py-2"><span>{{ $linha['nome'] }}</span><span class="font-medium text-titulo">{{ $real($linha['valor']) }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($veTudo)
        {{-- Painel do administrador (D25) --}}
        <section data-personalizavel="financeiro.honorarios.bloco_total_devido_por_usuario" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-3 font-semibold text-titulo">Total devido por usuário</h2>
            <ul class="space-y-1 text-base">
                <li class="flex gap-3 px-3 text-base text-texto-secundario"><span class="flex-1">Usuário</span><span class="w-28 text-right">Previsto</span><span class="w-28 text-right">Retido</span><span class="w-28 text-right">Liberado</span><span class="w-28 text-right">Total devido</span><span class="w-24"></span></li>
                @forelse ($painel as $linha)
                    <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="flex-1">{{ $linha['usuario']->name }}</span>
                        <span class="w-28 text-right">{{ $real($linha['previsto']) }}</span>
                        <span class="w-28 text-right">{{ $real($linha['retido']) }}</span>
                        <span class="w-28 text-right">{{ $real($linha['liberado']) }}</span>
                        <span class="w-28 text-right font-semibold">{{ $real($linha['total_devido']) }}</span>
                        <span class="w-24 text-base {{ $linha['bloqueado'] ? 'text-red-700' : 'text-texto-secundario' }}">{{ $linha['bloqueado'] ? 'Bloqueado' : 'Livre' }}</span>
                    </li>
                @empty
                    <li class="px-3 text-texto-suave">Nenhum honorário a pagar.</li>
                @endforelse
            </ul>
        </section>

        <section data-personalizavel="financeiro.honorarios.bloco_prontos_para_pagar_recebidos" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-3 font-semibold text-titulo">Prontos para pagar (recebidos)</h2>
            <ul class="space-y-1 text-base">
                @forelse ($aPagar as $linha)
                    <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="w-48">{{ $linha->beneficiario_tipo === \App\Enums\TipoBeneficiario::Usuario ? ($nomes[$linha->beneficiario_id] ?? '—') : ($contatos[$linha->beneficiario_id] ?? 'Indicação') }}</span>
                        <a href="{{ route('financeiro.lancamentos.show', $linha->lancamento) }}" class="flex-1 hover:underline">{{ $linha->lancamento->descricao }}</a>
                        <span class="w-28 text-right font-medium">{{ $real($linha->valor_aplicado) }}</span>
                        <form method="POST" action="{{ route('financeiro.honorarios.pagar', $linha) }}">@csrf<button class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo"><x-icone nome="pagar" pequeno class="inline align-[-0.15em]" /> Pagar</button></form>
                    </li>
                @empty
                    <li class="px-3 text-texto-suave">Nada pronto para pagar.</li>
                @endforelse
            </ul>
        </section>
    @endif

    <section data-personalizavel="financeiro.honorarios.bloco_meus_honorarios" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-3 font-semibold text-titulo">Meus honorários</h2>
        <ul class="space-y-1 text-base">
            @forelse ($minhas as $linha)
                <li class="flex flex-wrap gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-24 text-texto-secundario">{{ $linha->lancamento->data_competencia->format('d/m/Y') }}</span>
                    <span class="flex-1">{{ $linha->lancamento->descricao }}</span>
                    <span class="w-28 text-right font-medium">{{ $real($linha->valor_aplicado) }}</span>
                    <span class="w-24 text-base">{{ $linha->situacao->rotulo() }}</span>
                </li>
            @empty
                <li class="px-3 text-texto-suave">Nenhum honorário seu ainda.</li>
            @endforelse
        </ul>
    </section>

</x-layouts.app>
