@php $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.'); @endphp

<x-layouts.app titulo="Honorários">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($veTudo)
        {{-- Painel do administrador (D25) --}}
        <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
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

        <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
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

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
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

    @can('gerir-regras-rateio')
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-3 flex items-center">
                <h2 class="flex-1 font-semibold text-titulo">Regras de rateio</h2>
                <a href="{{ route('financeiro.regras.nova') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">+ Nova regra</a>
            </div>
            <ul class="space-y-2 text-base">
                @forelse ($regras as $regra)
                    <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="flex-1 font-medium">{{ $regra->nome }}</span>
                        <span class="text-base text-texto-secundario">{{ $regra->escopo->rotulo() }}{{ $regra->area ? ' · '.$regra->area->nome : '' }} · desde {{ $regra->vigencia_inicio->format('d/m/Y') }}</span>
                        <span class="text-base">{{ $regra->itens->map(fn ($item) => number_format((float) $item->percentual, 0).'%')->implode(' / ') }}</span>
                        <a href="{{ route('financeiro.regras.editar', $regra) }}" class="text-base text-acento-forte hover:underline"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
                    </li>
                @empty
                    <li class="px-3 text-texto-suave">Nenhuma regra cadastrada.</li>
                @endforelse
            </ul>
        </section>
    @endcan
</x-layouts.app>
