@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $botao = 'rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto';
    $botaoExcluir = 'rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800';
@endphp

<x-layouts.app titulo="Financeiro">
<div x-data="{ aba: sessionStorage.getItem('aba:'+location.pathname) || 'pasta', trocar(n) { this.aba = n; sessionStorage.setItem('aba:'+location.pathname, n) } }">

    <nav role="tablist" aria-label="Seções do financeiro" class="mb-6 flex flex-wrap gap-2 text-base">
        <button type="button" role="tab" @click="trocar('pasta')" :aria-selected="aba === 'pasta'" :class="aba === 'pasta' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Pasta</button>
        <button type="button" role="tab" @click="trocar('cadastros')" :aria-selected="aba === 'cadastros'" :class="aba === 'cadastros' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Cadastros</button>
        <button type="button" role="tab" @click="trocar('retencoes')" :aria-selected="aba === 'retencoes'" :class="aba === 'retencoes' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Retenções</button>
        @can('gerir-regras-rateio')
            <button type="button" role="tab" @click="trocar('rateio')" :aria-selected="aba === 'rateio'" :class="aba === 'rateio' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Rateio</button>
        @endcan
        <button type="button" role="tab" @click="trocar('integracoes')" :aria-selected="aba === 'integracoes'" :class="aba === 'integracoes' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Integrações</button>
    </nav>
    <div x-show="aba === 'pasta'" x-cloak>
    <section class="max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Pasta dos extratos e lançamentos</h2>
        <p class="mb-4 text-base text-texto-secundario">
            Os extratos mensais de cada caixa e a listagem de lançamentos do mês anterior são gerados automaticamente no dia 1º e salvos nesta pasta do OneDrive.
        </p>
        <dl class="mb-4 space-y-1 text-base">
            <div><dt class="inline text-texto-secundario">Pasta atual:</dt>
                <dd class="inline font-medium text-titulo">{{ $conexao?->financeiro_caminho ?? 'Não escolhida' }}</dd></div>
        </dl>
        @if ($conexao?->refresh_token)
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('configuracoes.onedrive.index', ['escolher' => 'financeiro']) }}" class="{{ $botao }}">
                    {{ $conexao->financeiro_item_id ? 'Trocar pasta' : 'Escolher pasta' }}
                </a>
                @if ($conexao->financeiro_item_id)
                    <form method="POST" action="{{ route('configuracoes.financeiro.arquivar') }}">
                        @csrf
                        <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave">Gerar agora (mês anterior)</button>
                    </form>
                @endif
            </div>
            @error('financeiro')<p class="mt-3 text-base text-red-700">{{ $message }}</p>@enderror
        @else
            <p class="text-base text-red-700">Conecte primeiro o OneDrive do escritório em Integrações › OneDrive.</p>
        @endif
    </section>
    </div>

    <div x-show="aba === 'cadastros'" x-cloak>
    {{-- Caixas: incluir, editar, excluir (com motivo) e restaurar. --}}
    {{-- Formas de pagamento e categorias de lançamento: cadastro próprio, igual ao das listas do sistema. --}}
    @foreach ([
        'meios-pagamento' => ['Meios de pagamento', 'Cartão de crédito, cartão de débito, Pix, transferência bancária, retenção em conta, boleto bancário, dinheiro, cheque e outros.'],
        'formas-pagamento' => ['Formas de pagamento', 'Como o honorário foi combinado: inicial, inicial + parcelamento, inicial + % de êxito, sem inicial + % de êxito, à vista e pro bono.'],
        'categorias-lancamento' => ['Categorias de lançamento', 'Categorias dos lançamentos. Marque as de salário para o acerto dos estagiários e da equipe.'],
    ] as $chaveLista => [$tituloLista, $descricaoLista])
        <section class="mt-8 max-w-4xl rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-{{ $chaveLista }}">
            <h2 id="titulo-{{ $chaveLista }}" class="mb-2 font-semibold text-titulo">{{ $tituloLista }}</h2>
            <p class="mb-4 text-base text-texto-secundario">{{ $descricaoLista }}</p>
        </section>
        @include('configuracoes.partials.lista-itens', [
            'lista' => $chaveLista,
            'definicao' => $listasFinanceiro[$chaveLista]['definicao'],
            'itens' => $listasFinanceiro[$chaveLista]['itens'],
            'excluidos' => $listasFinanceiro[$chaveLista]['excluidos'],
        ])
    @endforeach
    {{-- Datas de pagamento: salário, comissão e excedente de comissões. Editáveis pelo administrador. --}}
    @php($datas = \App\Support\DatasPagamento::atuais())
    <section class="mt-8 max-w-4xl rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-datas-pagamento">
        <h2 id="titulo-datas-pagamento" class="mb-2 font-semibold text-titulo">Datas de pagamento</h2>
        <p class="mb-4 text-base text-texto-secundario">Usadas no fechamento de honorários e comissões. Altere quando precisar.</p>
        <form method="POST" action="{{ route('configuracoes.financeiro.datas') }}" class="flex flex-wrap items-end gap-4 text-base">
            @csrf
            @method('PUT')
            <label class="flex flex-col">Salário (dia do mês)
                <input name="salario" type="number" min="1" max="31" value="{{ $datas['salario'] }}" class="w-24 rounded-pill bg-areia-clara px-3 py-2 outline-none">
            </label>
            <label class="flex flex-col">1ª data de comissões (dia do mês)
                <input name="comissao_1" type="number" min="1" max="31" value="{{ $datas['comissao_1'] }}" class="w-24 rounded-pill bg-areia-clara px-3 py-2 outline-none">
            </label>
            <label class="flex flex-col">2ª data de comissões (último dia = "Último dia do mês")
                <select name="comissao_2" class="rounded-pill bg-areia-clara px-3 py-2 outline-none">
                    <option value="ultimo" @selected($datas['comissao_2'] === 'ultimo')>Último dia do mês</option>
                    @foreach (range(1, 31) as $dia)
                        <option value="{{ $dia }}" @selected((string) $datas['comissao_2'] === (string) $dia)>Dia {{ $dia }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Salvar datas</button>
        </form>
    </section>
    <section class="mt-8 max-w-4xl rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-caixas">
        <h2 id="titulo-caixas" class="mb-4 font-semibold text-titulo">Caixas</h2>

        <form method="POST" action="{{ route('configuracoes.listas.store', 'caixas') }}" class="mb-6 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="ativo" value="1">
            <div class="min-w-64 flex-1">
                <label for="caixa-nova" class="{{ $rotulo }}">Nome da caixa</label>
                <input id="caixa-nova" name="nome" required maxlength="80" class="{{ $campo }}">
            </div>
            <button type="submit" class="{{ $botao }}">Incluir caixa</button>
        </form>

        <ul class="space-y-2">
            @forelse ($caixasLista as $caixa)
                <li>
                    <details class="rounded-card bg-areia-clara p-4">
                        <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 text-base">
                            <span class="font-medium text-titulo">{{ $caixa->nome }}</span>
                            <span class="text-texto-secundario">{{ $caixa->ativo ? 'ativa' : 'inativa' }}</span>
                        </summary>
                        <form method="POST" action="{{ route('configuracoes.listas.update', ['caixas', $caixa->id]) }}" class="mt-4 flex flex-wrap items-end gap-3">
                            @csrf
                            @method('PUT')
                            <div class="min-w-64 flex-1">
                                <label class="{{ $rotulo }}">Nome</label>
                                <input name="nome" value="{{ $caixa->nome }}" required maxlength="80" class="{{ $campo }}">
                            </div>
                            <label class="flex items-center gap-2 text-base">
                                <input type="hidden" name="ativo" value="0">
                                <input type="checkbox" name="ativo" value="1" @checked($caixa->ativo) class="size-4 accent-acento-forte">
                                Ativa
                            </label>
                            <button type="submit" class="{{ $botao }}">Salvar</button>
                        </form>
                        <form method="POST" action="{{ route('configuracoes.listas.destroy', ['caixas', $caixa->id]) }}" class="mt-4 flex flex-wrap items-end gap-3">
                            @csrf
                            @method('DELETE')
                            <div class="min-w-64 flex-1">
                                <label class="{{ $rotulo }}">Motivo da exclusão</label>
                                <input name="motivo" required maxlength="500" class="{{ $campo }}">
                            </div>
                            <button type="submit" class="{{ $botaoExcluir }}">Excluir caixa</button>
                        </form>
                    </details>
                </li>
            @empty
                <li class="px-3 text-texto-suave">Nenhuma caixa cadastrada.</li>
            @endforelse
        </ul>

        @if ($caixasExcluidas->isNotEmpty())
            <h3 class="mb-2 mt-6 text-base font-semibold text-titulo">Excluídas</h3>
            <ul class="space-y-2">
                @foreach ($caixasExcluidas as $excluida)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-card bg-areia-clara p-4 text-base">
                        <div>
                            <p class="font-medium text-texto-secundario">{{ $excluida->nome }}</p>
                            <p class="text-texto-suave">Excluída{{ $excluida->excluido_em ? ' em '.$excluida->excluido_em->format('d/m/Y H:i') : '' }}{{ $excluida->motivo_exclusao ? ': '.$excluida->motivo_exclusao : '' }}</p>
                        </div>
                        @can('restaurar-registros')
                            <form method="POST" action="{{ route('configuracoes.listas.restaurar', ['caixas', $excluida->id]) }}">
                                @csrf
                                <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base hover:bg-acento-suave">Restaurar</button>
                            </form>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    </div>

    <div x-show="aba === 'retencoes'" x-cloak>
    {{-- Retenções: criar, editar, desativar e excluir (com motivo). --}}
    <div class="mt-8 max-w-4xl">
        @include('configuracoes.financeiro.retencoes')
    </div>
    </div>

    <div x-show="aba === 'rateio'" x-cloak>
    {{-- Regras de rateio: lista e formulário completo, na própria tela. --}}
    @can('gerir-regras-rateio')
        <section class="mt-8 max-w-4xl rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-rateio">
            <h2 id="titulo-rateio" class="mb-4 font-semibold text-titulo">Regras de rateio</h2>
            <p class="mb-4 text-base text-texto-secundario">Como cada honorário é dividido entre os beneficiários. Mudar a regra só afeta lançamentos futuros.</p>

            <details class="mb-6 rounded-card bg-areia-clara p-4">
                <summary class="cursor-pointer text-base font-medium text-titulo">+ Nova regra de rateio</summary>
                <div class="mt-4">@include('financeiro.partes.regra-form', ['regra' => null])</div>
            </details>

            <ul class="space-y-2">
                @forelse ($regrasRateio as $regra)
                    <li>
                        <details class="rounded-card bg-areia-clara p-4">
                            <summary class="flex cursor-pointer flex-wrap items-center gap-3 text-base">
                                <span class="flex-1 font-medium text-titulo">{{ $regra->nome }}</span>
                                <span class="text-texto-secundario">{{ $regra->escopo->rotulo() }}{{ $regra->area ? ' · '.$regra->area->nome : '' }} · desde {{ $regra->vigencia_inicio->format('d/m/Y') }}</span>
                                <span>{{ $regra->itens->map(fn ($item) => number_format((float) $item->percentual, 0).'%')->implode(' / ') }}</span>
                            </summary>
                            <div class="mt-4">@include('financeiro.partes.regra-form', ['regra' => $regra])</div>
                        </details>
                    </li>
                @empty
                    <li class="px-3 text-texto-suave">Nenhuma regra cadastrada.</li>
                @endforelse
            </ul>
        </section>
    @endcan
        </div>

    <div x-show="aba === 'integracoes'" x-cloak>
    {{-- Espaços reservados: a configuração será definida na próxima etapa. --}}
    <div class="mt-8 grid max-w-4xl gap-6 md:grid-cols-2">
        <section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-webhook">
            <h2 id="titulo-webhook" class="mb-1 font-semibold text-titulo">Webhook</h2>
            <p class="text-base text-texto-secundario">Espaço reservado para a configuração do webhook de pagamentos.</p>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-mercadopago">
            <h2 id="titulo-mercadopago" class="mb-1 font-semibold text-titulo">Mercado Pago</h2>
            <p class="text-base text-texto-secundario">Espaço reservado para a configuração da integração com o Mercado Pago.</p>
        </section>
    </div>
    </div>
    </div>
</x-layouts.app>
