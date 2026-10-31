@php
    $nomeDaEntidade = match (true) {
        $entidade instanceof \App\Models\Processo => 'Processo '.($entidade->numeroCnjFormatado() ?? 'extrajudicial').($entidade->codigo_pasta ? ' · '.$entidade->codigo_pasta : ''),
        $entidade instanceof \App\Models\Contato => $entidade->nome.($entidade->codigo_pasta ? ' · '.$entidade->codigo_pasta : ''),
        default => null,
    };
    $podeEnviar = ! $somenteLeitura && auth()->user()->can('documentos.criar');
    $tamanho = function (?int $bytes): string {
        if ($bytes === null) {
            return '';
        }

        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : max(1, (int) round($bytes / 1024)).' KB';
    };
@endphp

<x-layouts.app titulo="Arquivos">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if (! $pronto)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">
            O OneDrive ainda não está conectado. O administrador conecta em Configurações › Integrações › OneDrive.
        </p>
    @else
        {{-- Escolher cliente ou processo. Quem vê a raiz navega direto nela; o atalho fica recolhido. --}}
        <details class="mb-6 rounded-card bg-superficie p-4 shadow-suave" @if (! $veRaiz || $entidade) open @endif>
        <summary class="cursor-pointer text-sm font-medium text-titulo">Ir para a pasta de um cliente ou processo</summary>
        @if ($entidade && $veRaiz)
            <a href="{{ route('arquivos.index') }}" class="mt-2 inline-block text-sm text-acento-forte hover:underline">‹ Voltar à pasta raiz</a>
        @endif
        <form method="GET" action="{{ route('arquivos.index') }}" class="mt-4 grid gap-4 lg:grid-cols-2">
            <div>
                <x-seletor-contato nome="contato_id" rotulo="Cliente" :contato="$entidade instanceof \App\Models\Contato ? $entidade : null" />
                <button type="submit" class="-mt-2 rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Abrir a pasta do cliente</button>
            </div>
            <div>
                <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                <button type="submit" class="-mt-2 rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Abrir a pasta do processo</button>
            </div>
        </form>
        </details>

        @if ($somenteLeitura)
            <p class="mb-4 rounded-pill bg-amber-100 px-4 py-2 text-sm text-amber-900">Este ambiente só lê o OneDrive: enviar e criar pastas é feito em produção.</p>
        @endif

        @if ($entidade && ! $base)
            {{-- Ainda sem pasta --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-2 font-semibold text-titulo">{{ $nomeDaEntidade }}</h2>
                <p class="mb-4 text-sm text-texto-secundario">Ainda não tem pasta no OneDrive.</p>
                @if ($podeEnviar)
                    <form method="POST" action="{{ route('arquivos.pasta', $contexto) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @if ($tipo === 'contato')
                            <div>
                                <label for="area_id" class="mb-1 block text-sm font-medium">Área da pasta</label>
                                <select id="area_id" name="area_id" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}">{{ $area->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Criar a pasta</button>
                    </form>
                    <p class="mt-2 text-xs text-texto-secundario">Cliente antigo, que já tem pasta? O administrador vincula a pasta existente, sem duplicar.</p>
                @endif
            </section>
        @elseif (! $base)
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Escolha um cliente ou processo para abrir a pasta.</p>
        @else
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <div class="flex-1">
                        <h2 class="font-semibold text-titulo">{{ $nomeDaEntidade ?? 'Pasta raiz' }}</h2>
                        <p class="text-sm text-texto-secundario">📁 {{ trim(\Illuminate\Support\Str::after((string) ($atual['parentReference']['path'] ?? ''), 'root:').'/'.($atual['name'] ?? ''), '/') }}</p>
                    </div>
                    @if (($atual['id'] ?? null) !== $base)
                        <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $atual['parentReference']['id'] ?? $base]) }}" class="rounded-pill bg-superficie px-4 py-2 text-sm ring-1 ring-acento hover:bg-acento-suave">‹ Voltar uma pasta</a>
                    @endif
                    @if ($veRaiz && ! $erro)
                        <a href="{{ route('arquivos.compartilhar', [...$contexto, 'item' => $atual['id'], 'pasta' => $atual['id']]) }}" class="rounded-pill bg-superficie px-4 py-2 text-sm ring-1 ring-acento hover:bg-acento-suave">Compartilhar esta pasta</a>
                    @endif
                    @if ($podeEnviar && ! $erro)
                        {{-- Nova pasta aqui. --}}
                        <details class="relative">
                            <summary class="cursor-pointer list-none rounded-pill bg-superficie px-4 py-2 text-sm ring-1 ring-acento hover:bg-acento-suave">+ Nova pasta</summary>
                            <form method="POST" action="{{ route('arquivos.nova-pasta', $contexto) }}" class="absolute right-0 z-10 mt-2 flex w-80 gap-2 rounded-card bg-superficie p-3 shadow-suave">
                                @csrf
                                <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                                <input name="nome" required maxlength="200" placeholder="Nome da pasta" aria-label="Nome da pasta" class="flex-1 rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                                <button type="submit" class="rounded-pill bg-acento px-3 py-2 text-sm font-semibold text-titulo">Criar</button>
                            </form>
                        </details>
                    @endif
                </div>

                @if ($erro)
                    <p class="mb-4 text-sm text-red-700">{{ $erro }}</p>
                @endif

                {{-- Envio direto ao OneDrive. Mesmo nome sobrescreve, com confirmação; nada é apagado. --}}
                @if ($podeEnviar && ! $erro)
                    <div class="mb-4 rounded-card bg-areia-clara p-4" x-data="envioOneDrive(@js(route('arquivos.sessao')), @js(route('arquivos.concluido')), @js(csrf_token()), @js($atual['id']), @js($contexto))">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">
                            <input type="file" multiple class="sr-only" @change="enviar($event)" :disabled="enviando">
                            Enviar arquivos para esta pasta
                        </label>
                        <span x-show="enviando" x-cloak class="ml-3 text-sm">Enviando… <span x-text="progresso"></span>%</span>
                        <p x-show="mensagem" x-cloak x-text="mensagem" class="mt-2 text-sm text-red-700"></p>
                        <p class="mt-2 text-xs text-texto-secundario">Os arquivos vão direto ao OneDrive. Com o mesmo nome, o arquivo é sobrescrito e o OneDrive guarda a versão anterior. Nada é apagado pelo Holocron.</p>
                    </div>
                @endif

                <ul class="space-y-1">
                    @forelse ($itens as $item)
                        <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 text-sm hover:bg-areia-clara">
                            @if (isset($item['folder']))
                                <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $item['id']]) }}" class="min-w-64 flex-1 font-medium text-acento-forte hover:underline">📁 {{ $item['name'] }}</a>
                                <span class="text-xs text-texto-secundario">{{ $item['folder']['childCount'] ?? '' }}</span>
                            @else
                                <a href="{{ route('arquivos.abrir', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="min-w-64 flex-1 hover:underline">📄 {{ $item['name'] }}</a>
                                <span class="w-20 text-xs text-texto-secundario">{{ $tamanho($item['size'] ?? null) }}</span>
                                <span class="w-40 text-xs text-texto-secundario">{{ isset($item['lastModifiedDateTime']) ? \Illuminate\Support\Carbon::parse($item['lastModifiedDateTime'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') : '' }} · {{ $item['lastModifiedBy']['user']['displayName'] ?? '' }}</span>
                                <a href="{{ route('arquivos.baixar', [...$contexto, 'item' => $item['id']]) }}" class="text-xs text-acento-forte hover:underline">Baixar</a>
                                <a href="{{ route('arquivos.versoes', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="text-xs text-acento-forte hover:underline">Versões</a>
                            @endif
                            {{-- Mover e renomear (a estrutura do escritório é protegida). Não existe excluir. --}}
                            @if ($podeEnviar && auth()->user()->can('documentos.editar'))
                                <a href="{{ route('arquivos.destino', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id'], 'destino' => $atual['id']]) }}" class="text-xs text-acento-forte hover:underline">Mover</a>
                            @endif
                            @if ($veRaiz)
                                <a href="{{ route('arquivos.compartilhar', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="text-xs text-acento-forte hover:underline">Compartilhar</a>
                            @endif
                            @if ($podeEnviar && auth()->user()->can('documentos.editar'))
                                <details class="relative">
                                    <summary class="cursor-pointer list-none text-xs text-acento-forte hover:underline">Renomear</summary>
                                    <form method="POST" action="{{ route('arquivos.renomear', $contexto) }}" class="absolute right-0 z-10 mt-2 flex w-80 gap-2 rounded-card bg-superficie p-3 shadow-suave">
                                        @csrf
                                        <input type="hidden" name="item" value="{{ $item['id'] }}">
                                        <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                                        <input name="nome" required maxlength="200" value="{{ $item['name'] }}" aria-label="Novo nome" class="flex-1 rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-2 text-sm font-semibold text-titulo">Salvar</button>
                                    </form>
                                </details>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-texto-suave">Pasta vazia.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    @endif
</x-layouts.app>
