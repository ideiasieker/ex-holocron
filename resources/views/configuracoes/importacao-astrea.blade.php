<x-layouts.app titulo="Importação do Astrea">
    @php
        $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
        $rotulos = [
            \App\Models\RevisaoImportacao::PENDENTE => 'Pendente',
            \App\Models\RevisaoImportacao::APROVADO => 'Aprovado',
            \App\Models\RevisaoImportacao::REVISAR => 'Para revisar',
        ];
        $conta = fn (string $tipo, ?string $status = null): int => $contagens
            ->filter(fn ($linha) => $linha->entidade === $tipo && ($status === null || $linha->status === $status))
            ->sum('total');
        $totalPendentes = $contagens->where('status', \App\Models\RevisaoImportacao::PENDENTE)->sum('total');
    @endphp

    <p class="mb-6 text-sm text-texto-secundario">
        Revise os dados trazidos do Astrea. Só o administrador aprova. Registros aprovados ficam como estão; os marcados para revisar seguem para conferência.
        @if ($ultimaImportacao)
            Última atualização da importação: {{ \Illuminate\Support\Carbon::parse($ultimaImportacao)->format('d/m/Y H:i') }}.
        @endif
    </p>

    {{-- Banco de dados: importar do Astrea, exportar e limpar --}}
    <div class="mb-6 grid gap-4 xl:grid-cols-3">
        <section class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Importar do Astrea</h2>
            <p class="mb-4 text-sm text-texto-secundario">Envie o backup total e, se houver, os diferenciais. Os diferenciais entram em ordem de nome de arquivo. A importação roda em segundo plano.</p>

            @php
                $situacoes = [
                    \App\Services\EstadoImportacaoAstrea::EM_FILA => 'Na fila',
                    \App\Services\EstadoImportacaoAstrea::EM_ANDAMENTO => 'Em andamento',
                    \App\Services\EstadoImportacaoAstrea::CONCLUIDA => 'Concluída',
                    \App\Services\EstadoImportacaoAstrea::ERRO => 'Erro',
                ];
            @endphp
            @if (! empty($estado['status']))
                <div class="mb-4 rounded-card bg-areia-clara p-3 text-sm">
                    <p class="font-medium text-titulo">{{ $situacoes[$estado['status']] ?? $estado['status'] }}</p>
                    @if (! empty($estado['enviado_em']))
                        <p class="text-texto-secundario">Enviado em {{ \Illuminate\Support\Carbon::parse($estado['enviado_em'])->format('d/m/Y H:i') }}</p>
                    @endif
                    @if (($estado['status'] ?? null) === \App\Services\EstadoImportacaoAstrea::CONCLUIDA)
                        <p class="text-texto-secundario">{{ $estado['avisos'] ?? 0 }} avisos. Veja a lista abaixo.</p>
                        <ul class="mt-2 space-y-1 tabular-nums">
                            @foreach (($estado['contagem'] ?? []) as $item => $total)
                                <li class="flex justify-between gap-4"><span>{{ $item }}</span><span>{{ $total }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @if (($estado['status'] ?? null) === \App\Services\EstadoImportacaoAstrea::ERRO)
                        <p class="text-texto-secundario">{{ $estado['erro'] ?? '' }}</p>
                    @endif
                </div>
            @endif

            @error('astrea')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
            @error('total')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
            @error('diferenciais.*')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror

            <form method="POST" action="{{ route('configuracoes.importacao-astrea.astrea.importar') }}" enctype="multipart/form-data" class="space-y-3" x-data="{ criar: false }">
                @csrf
                <div>
                    <label for="total" class="mb-1 block text-sm font-medium">Backup total (.zip)</label>
                    <input id="total" name="total" type="file" accept=".zip" required @disabled($emAndamento) class="block w-full text-sm">
                </div>
                <div>
                    <label for="diferenciais" class="mb-1 block text-sm font-medium">Diferenciais (.zip, opcional)</label>
                    <input id="diferenciais" name="diferenciais[]" type="file" accept=".zip" multiple @disabled($emAndamento) class="block w-full text-sm">
                </div>
                <div>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="criar_usuarios" value="1" x-model="criar" @disabled($emAndamento) class="mt-1">
                        <span>Criar os usuários do Astrea antes de importar (quem já existe não muda)</span>
                    </label>
                </div>
                <div x-show="criar" x-cloak class="space-y-2 rounded-card bg-areia-clara p-3">
                    <p class="text-xs text-texto-secundario">A senha padrão vale só para os usuários novos. Cada um cadastra o 2FA no primeiro acesso.</p>
                    @error('criar_usuarios')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    @error('senha_padrao')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    @error('senha_padrao_confirmacao')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <input name="senha_padrao" type="password" autocomplete="new-password" placeholder="Senha padrão" @disabled($emAndamento)
                        class="block w-full rounded-pill bg-superficie px-3 py-2 text-sm outline-none">
                    <input name="senha_padrao_confirmacao" type="password" autocomplete="new-password" placeholder="Repita a senha padrão" @disabled($emAndamento)
                        class="block w-full rounded-pill bg-superficie px-3 py-2 text-sm outline-none">
                </div>
                <button type="submit" @disabled($emAndamento) class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto disabled:opacity-50"
                    onclick="return confirm('Importar os backups do Astrea? Registros já importados são atualizados, não duplicados.')">Enviar e importar</button>
            </form>
        </section>

        <section class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Exportar banco do Holocron</h2>
            <p class="mb-4 text-sm text-texto-secundario">Baixa um zip com todas as tabelas (um arquivo .jsonl por tabela) e um manifesto com as contagens. Contém dados de clientes: guarde no seu computador.</p>
            <a href="{{ route('configuracoes.importacao-astrea.banco.exportar') }}" class="inline-block rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Exportar banco</a>
        </section>

        <section class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Limpar banco de dados</h2>
            <p class="mb-4 text-sm text-texto-secundario">
                Apaga {{ count($tabelasLimpaveis) }} tabelas de dados (processos, contatos, financeiro, agenda, e-mails, importações) e todos os usuários, menos a sua conta.
                Mantém configurações, integrações (OneDrive, Google, e-mail), catálogos, modelos e dados do escritório. Não tem como desfazer: exporte antes.
            </p>
            @error('limpeza')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
            @error('confirmacao')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
            @error('backup')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('configuracoes.importacao-astrea.banco.limpar') }}" class="space-y-3">
                @csrf
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="backup" value="1" class="mt-1" @disabled($emAndamento)>
                    <span>Já baixei a exportação do banco.</span>
                </label>
                <div>
                    <label for="confirmacao" class="mb-1 block text-sm font-medium">Digite LIMPAR BANCO</label>
                    <input id="confirmacao" name="confirmacao" type="text" autocomplete="off" @disabled($emAndamento)
                        class="w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                </div>
                <button type="submit" @disabled($emAndamento) class="rounded-pill border border-borda bg-superficie px-4 py-2 text-sm font-semibold text-titulo hover:bg-areia-clara disabled:opacity-50"
                    onclick="return confirm('Limpar o banco de dados? Essa ação não tem como desfazer.')">Limpar banco</button>
            </form>
        </section>
    </div>

    {{-- Dados por área: exportar, importar e limpar cada área --}}
    <section class="mb-6 rounded-card bg-superficie p-5 shadow-suave">
        <h2 class="mb-1 text-base font-semibold text-titulo">Dados por área</h2>
        <p class="mb-4 text-sm text-texto-secundario">
            Exporte, importe ou limpe só uma área. Importar exige área vazia. Limpar desliga as ligações de outras áreas (campos opcionais viram vazio) e recusa se alguma ligação obrigatória impedir.
        </p>
        @error('area')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-borda text-left text-texto-secundario">
                        <th class="px-3 py-2 font-medium">Área</th>
                        <th class="px-3 py-2 text-right font-medium">Registros</th>
                        <th class="px-3 py-2 font-medium">Exportar</th>
                        <th class="px-3 py-2 font-medium">Importar</th>
                        <th class="px-3 py-2 font-medium">Limpar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($areas as $area)
                        <tr class="border-b border-borda hover:bg-areia-clara">
                            <td class="px-3 py-3 font-medium text-titulo">{{ $area['rotulo'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($area['registros'], 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                <a href="{{ route('configuracoes.importacao-astrea.areas.exportar', $area['chave']) }}" class="rounded-pill bg-areia-clara px-3 py-1 text-xs font-medium text-acento-forte">Exportar</a>
                            </td>
                            <td class="px-3 py-3">
                                <details>
                                    <summary class="cursor-pointer rounded-pill bg-areia-clara px-3 py-1 text-xs font-medium text-acento-forte">Importar</summary>
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.areas.importar', $area['chave']) }}" enctype="multipart/form-data" class="mt-2 space-y-2"
                                        data-pergunta="Importar o arquivo para {{ $area['rotulo'] }}? A área precisa estar vazia." onsubmit="return confirm(this.dataset.pergunta)">
                                        @csrf
                                        <input type="file" name="arquivo" accept=".zip" required class="block w-full text-xs">
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo hover:bg-acento-texto">Importar</button>
                                    </form>
                                </details>
                            </td>
                            <td class="px-3 py-3">
                                <details>
                                    <summary class="cursor-pointer rounded-pill border border-borda bg-superficie px-3 py-1 text-xs font-medium text-titulo">Limpar</summary>
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.areas.limpar', $area['chave']) }}" class="mt-2 space-y-2">
                                        @csrf
                                        <label class="flex items-start gap-2 text-xs">
                                            <input type="checkbox" name="backup" value="1" class="mt-0.5">
                                            <span>Já baixei a exportação desta área.</span>
                                        </label>
                                        <input type="text" name="confirmacao" placeholder="Digite LIMPAR" autocomplete="off" class="w-full rounded-pill bg-areia-clara px-3 py-1 text-xs outline-none">
                                        <button type="submit" class="rounded-pill border border-borda bg-superficie px-3 py-1 text-xs font-semibold text-titulo hover:bg-areia-clara"
                                            data-pergunta="Limpar {{ $area['rotulo'] }}? Não tem como desfazer." onclick="return confirm(this.dataset.pergunta)">Limpar área</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Resumo por tipo --}}
    <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-6">
        @foreach ($tipos as $chave => $rotulo)
            <div class="rounded-card bg-superficie p-4 shadow-suave">
                <p class="text-xs text-texto-secundario">{{ $rotulo }}</p>
                <p class="text-2xl font-semibold tabular-nums text-titulo">{{ $conta($chave) }}</p>
                <p class="text-xs text-texto-secundario">{{ $conta($chave, \App\Models\RevisaoImportacao::PENDENTE) }} pendentes · {{ $conta($chave, \App\Models\RevisaoImportacao::APROVADO) }} aprovados</p>
            </div>
        @endforeach
    </div>

    {{-- Filtros e aprovação em lote --}}
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('configuracoes.importacao-astrea.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
                <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todos</option>
                    @foreach ($tipos as $chave => $rotulo)
                        <option value="{{ $chave }}" @selected(($filtros['tipo'] ?? '') === $chave)>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Situação</label>
                <select id="status" name="status" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todas</option>
                    @foreach ($rotulos as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['status'] ?? '') === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <form method="POST" action="{{ route('configuracoes.importacao-astrea.lote') }}" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="tipo" value="{{ $filtros['tipo'] ?? '' }}">
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto"
                onclick="return confirm('Aprovar todos os pendentes {{ isset($tipos[$filtros['tipo'] ?? '']) ? 'deste tipo' : 'de todos os tipos' }}? Essa ação registra você como aprovador.')">
                Aprovar todos os pendentes{{ isset($tipos[$filtros['tipo'] ?? '']) ? ' de '.mb_strtolower($tipos[$filtros['tipo']]) : '' }}
            </button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full min-w-[56rem] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Registro</th>
                    <th scope="col" class="px-4 py-3 font-medium">Código no Astrea</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                    <th scope="col" class="px-4 py-3 font-medium">Aprovado por</th>
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registros as $registro)
                    @php
                        $revisao = $registro->revisao;
                        $status = $revisao?->status ?? \App\Models\RevisaoImportacao::PENDENTE;
                    @endphp
                    <tr class="border-t border-borda hover:bg-areia-clara">
                        <td class="px-4 py-3">{{ $tipos[$registro->entidade] ?? $registro->entidade }}</td>
                        <td class="px-4 py-3 font-medium text-titulo">{{ \App\Http\Controllers\Configuracoes\ImportacaoAstreaController::rotuloDo($registro->referencia) }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-texto-secundario">{{ $registro->codigo_externo }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-pill px-3 py-1 text-xs font-medium',
                                'bg-acento-suave text-acento-forte' => $status === \App\Models\RevisaoImportacao::APROVADO,
                                'bg-amber-100 text-amber-800' => $status === \App\Models\RevisaoImportacao::REVISAR,
                                'bg-areia-clara' => $status === \App\Models\RevisaoImportacao::PENDENTE,
                            ])>{{ $rotulos[$status] ?? $status }}</span>
                        </td>
                        <td class="px-4 py-3 text-texto-secundario">
                            {{ $revisao?->aprovador?->name ?? '—' }}
                            @if ($revisao?->aprovado_em) <span class="block text-xs">{{ $revisao->aprovado_em->format('d/m/Y H:i') }}</span> @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($revisao)
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.aprovar', $revisao) }}">
                                        @csrf
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo hover:bg-acento-texto">Aprovar</button>
                                    </form>
                                    <details class="relative">
                                        <summary class="cursor-pointer rounded-pill bg-areia-clara px-3 py-1 text-xs font-medium text-acento-forte">Revisar</summary>
                                        <form method="POST" action="{{ route('configuracoes.importacao-astrea.revisar', $revisao) }}" class="absolute right-0 z-10 mt-2 w-72 rounded-card bg-superficie p-4 shadow-suave">
                                            @csrf
                                            <textarea name="observacao" rows="2" maxlength="500" placeholder="O que precisa conferir" class="mb-2 block w-full rounded-card bg-areia-clara px-3 py-2 text-sm outline-none"></textarea>
                                            <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo">Marcar para revisar</button>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nenhum registro importado para revisar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $registros->links() }}</div>
</x-layouts.app>
