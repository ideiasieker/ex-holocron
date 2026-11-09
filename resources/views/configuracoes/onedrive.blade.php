@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $conectado = $conexao?->refresh_token !== null && $conexao?->refresh_token !== '';
@endphp

<x-layouts.app titulo="OneDrive">
    @if ($errors->any())
        <p class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if (config('services.microsoft.somente_leitura'))
        <p class="mb-6 rounded-card bg-amber-100 px-4 py-3 text-base text-amber-900">
            Este ambiente só lê o OneDrive: navega e abre os arquivos, mas não cria pastas nem envia arquivos. Criar e enviar é feito em produção.
        </p>
    @endif

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Conta</h2>

        @if (! $configurado)
            <p class="text-base text-texto-secundario">Faltam ONEDRIVE_CLIENT_ID e ONEDRIVE_CLIENT_SECRET no .env deste ambiente (pelo painel do EasyPanel).</p>
        @elseif (! $conectado)
            <p class="mb-4 text-base text-texto-secundario">Entre com a conta Microsoft 365 do escritório, a que tem a pasta do escritório no OneDrive.</p>
            <form method="POST" action="{{ route('configuracoes.onedrive.conectar') }}">
                @csrf
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Conectar ao OneDrive</button>
            </form>
        @else
            <dl class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div><dt class="text-base text-texto-secundario">Conta</dt><dd class="text-base">{{ $conexao->conta_nome }} · {{ $conexao->conta_email }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Conectada por</dt><dd class="text-base">{{ $conexao->conectadoPor?->name }} em {{ $conexao->conectado_em?->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Pasta raiz</dt><dd class="text-base">{{ $conexao->raiz_caminho ?? 'Não escolhida' }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Pasta de modelos</dt><dd class="text-base">{{ $conexao->modelos_caminho ?? 'Não escolhida' }}</dd></div>
            </dl>
            @if ($conexao->ultimo_erro)
                <p class="mb-4 rounded-pill bg-red-50 px-4 py-2 text-base text-red-700">Último erro: {{ $conexao->ultimo_erro }}</p>
            @endif
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('configuracoes.onedrive.index', ['escolher' => 1]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $conexao->raiz_item_id ? 'Trocar a pasta raiz' : 'Escolher a pasta raiz' }}</a>
                <a href="{{ route('configuracoes.onedrive.index', ['escolher' => 'modelos']) }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave">{{ $conexao->modelos_item_id ? 'Trocar a pasta de modelos' : 'Escolher a pasta de modelos' }}</a>
                <form method="POST" action="{{ route('configuracoes.onedrive.conectar') }}">@csrf<button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave">Conectar de novo</button></form>
                <form method="POST" action="{{ route('configuracoes.onedrive.desconectar') }}">@csrf @method('DELETE')<button type="submit" class="rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50"><x-icone nome="sair" pequeno class="inline align-[-0.15em]" /> Desconectar</button></form>
            </div>
        @endif
    </section>

    {{-- Navegador para escolher a raiz ou a pasta de modelos. --}}
    @if ($escolhendo && $conectado)
        <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
            @if ($escolhendo === 'financeiro')
                <h2 class="mb-1 font-semibold text-titulo">Escolher a pasta do financeiro</h2>
                <p class="mb-4 text-base text-texto-secundario">Entre na pasta onde devem ficar os extratos mensais e os lançamentos do financeiro, e clique em "Usar esta pasta".</p>
            @elseif ($escolhendo === 'modelos')
                <h2 class="mb-1 font-semibold text-titulo">Escolher a pasta de modelos</h2>
                <p class="mb-4 text-base text-texto-secundario">Entre na pasta onde ficam os modelos de documentos (.docx) do escritório e clique em "Usar esta pasta". Ela aparece em Documentos › Modelos.</p>
            @else
                <h2 class="mb-1 font-semibold text-titulo">Escolher a pasta raiz</h2>
                <p class="mb-4 text-base text-texto-secundario">Entre nas pastas até a do escritório (ex.: DJURIC ADVOCACIA) e clique em "Usar esta pasta". Dentro dela devem ficar PROCESSOS e as demais.</p>
            @endif
            @if ($erro)
                <p class="mb-4 text-base text-red-700">{{ $erro }}</p>
            @elseif ($atual)
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <p class="font-medium">{{ $atual['name'] }}</p>
                    @if ($atual['id'] !== 'root')
                        <a href="{{ route('configuracoes.onedrive.index', ['escolher' => $escolhendo, 'pasta' => $atual['parentReference']['id'] ?? 'root']) }}" class="text-base text-titulo hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar uma pasta</a>
                        <form method="POST" action="{{ route(match ($escolhendo) { 'modelos' => 'configuracoes.onedrive.modelos', 'financeiro' => 'configuracoes.onedrive.financeiro', default => 'configuracoes.onedrive.raiz' }) }}" class="ml-auto">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $atual['id'] }}">
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Usar esta pasta</button>
                        </form>
                    @endif
                </div>
                <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($pastas as $pasta)
                        <li><a href="{{ route('configuracoes.onedrive.index', ['escolher' => $escolhendo, 'pasta' => $pasta['id']]) }}" class="block rounded-pill bg-areia-clara px-4 py-2 text-base hover:bg-acento-suave">📁 {{ $pasta['name'] }}</a></li>
                    @empty
                        <li class="text-base text-texto-suave">Nenhuma pasta aqui.</li>
                    @endforelse
                </ul>
            @endif
        </section>
    @endif

    {{-- Pasta de cada área dentro de PROCESSOS (especificação 8.3). --}}
    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Pastas das áreas</h2>
        <p class="mb-4 text-base text-texto-secundario">Dentro de PROCESSOS, cada área tem a sua pasta. O prefixo forma o código do cliente (CR + número = CR001). Escreva o nome exatamente como está no OneDrive.</p>
        <form method="POST" action="{{ route('configuracoes.onedrive.areas') }}" class="space-y-2">
            @csrf
            @method('PUT')
            @foreach ($areas as $area)
                <div class="grid items-center gap-3 sm:grid-cols-4">
                    <span class="text-base font-medium">{{ $area->nome }}</span>
                    <input name="areas[{{ $area->id }}][pasta_prefixo]" value="{{ old('areas.'.$area->id.'.pasta_prefixo', $area->pasta_prefixo) }}" maxlength="10" placeholder="Prefixo (ex.: CR)" aria-label="Prefixo de {{ $area->nome }}" class="{{ $campo }} uppercase">
                    <input name="areas[{{ $area->id }}][pasta_nome]" value="{{ old('areas.'.$area->id.'.pasta_nome', $area->pasta_nome) }}" maxlength="120" placeholder="Pasta (ex.: CR - CRIMINAL)" aria-label="Pasta de {{ $area->nome }}" class="{{ $campo }} sm:col-span-2">
                    <label class="flex items-center gap-2 text-base sm:col-span-3"><input type="checkbox" name="areas[{{ $area->id }}][cria_pastas_documentos]" value="1" ($area->cria_pastas_documentos) class="accent-acento-forte"> Criar as pastas de documentos do cliente (Documentos, Financeiro, Contratos e Tarefas)</label>
                </div>
            @endforeach
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar as pastas das áreas</button>
        </form>
    </section>

    {{-- Próximo número de cada prefixo (ex.: N313, CR036). --}}
    @php $prefixos = $areas->pluck('pasta_prefixo')->filter()->unique()->sort()->values(); @endphp
    @if ($prefixos->isNotEmpty())
        <section class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Próximo número das pastas</h2>
            <p class="mb-4 text-base text-texto-secundario">O sistema usa sempre o maior entre este número e o que já existe na pasta, então nunca repete. Útil enquanto o OneDrive ainda sincroniza as pastas antigas.</p>
            <form method="POST" action="{{ route('configuracoes.onedrive.sequencias') }}" class="flex flex-wrap items-end gap-4">
                @csrf
                @method('PUT')
                @foreach ($prefixos as $prefixo)
                    <div>
                        <label for="proximo-{{ $prefixo }}" class="mb-1 block text-base font-medium">Próximo {{ $prefixo }}</label>
                        <input id="proximo-{{ $prefixo }}" name="proximos[{{ $prefixo }}]" type="number" min="1" max="99999" value="{{ isset($sequencias[$prefixo]) ? $sequencias[$prefixo] + 1 : '' }}" placeholder="ex.: 313" class="{{ $campo }} w-32">
                    </div>
                @endforeach
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
            </form>
        </section>
    @endif

    <section class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Clientes antigos</h2>
        <p class="mb-4 text-base text-texto-secundario">Conferência dos clientes sem pasta e das pastas que já existem no OneDrive. O vínculo é feito depois da importação do sistema antigo.</p>
        <a href="{{ route('configuracoes.onedrive.vincular') }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave">Conferir clientes e pastas</a>
    </section>
</x-layouts.app>
