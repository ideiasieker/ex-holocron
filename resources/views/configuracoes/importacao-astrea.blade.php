<x-layouts.app titulo="Importação do Astrea">
    @php
        $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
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


    {{-- Banco de dados: importar do Astrea, exportar e limpar --}}
    <div class="mb-6 grid gap-4 xl:grid-cols-3">
        <section data-personalizavel="configuracoes.importacao_astrea.bloco_importar_do_astrea" class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Importar do Astrea</h2>
            <p class="mb-4 text-base text-texto-secundario">Envie o backup total e, se houver, os diferenciais. Os diferenciais entram em ordem de nome de arquivo. A importação roda em segundo plano.</p>

            @php
                $situacoes = [
                    \App\Services\EstadoImportacaoAstrea::EM_FILA => 'Na fila',
                    \App\Services\EstadoImportacaoAstrea::EM_ANDAMENTO => 'Em andamento',
                    \App\Services\EstadoImportacaoAstrea::CONCLUIDA => 'Concluída',
                    \App\Services\EstadoImportacaoAstrea::ERRO => 'Erro',
                ];
            @endphp
            @if (! empty($estado['status']))
                <div class="mb-4 rounded-card bg-areia-clara p-3 text-base">
                    <p class="font-medium text-titulo">{{ $situacoes[$estado['status']] ?? $estado['status'] }}</p>
                    @if (! empty($estado['enviado_em']))
                        <p class="text-texto-secundario">Enviado em {{ \Illuminate\Support\Carbon::parse($estado['enviado_em'])->format('d/m/Y H:i') }}</p>
                    @endif
                    @if (($estado['status'] ?? null) === \App\Services\EstadoImportacaoAstrea::CONCLUIDA)
                        <p class="text-texto-secundario">{{ $estado['avisos'] ?? 0 }} avisos para conferir.</p>
                    @endif
                    @if (($estado['status'] ?? null) === \App\Services\EstadoImportacaoAstrea::ERRO)
                        <p class="text-texto-secundario">{{ $estado['erro'] ?? '' }}</p>
                    @endif
                </div>
            @endif

            {{-- Avisos da última importação: o que ficou pendente e precisa de conferência à mão. --}}
            @if (! empty($estado['lista_avisos']))
                <details class="mb-4 rounded-card bg-areia-clara p-3 text-base" open>
                    <summary class="cursor-pointer font-medium text-titulo">Avisos para conferir ({{ count($estado['lista_avisos']) }})</summary>
                    <ul class="mt-3 max-h-96 list-disc space-y-1 overflow-y-auto pl-5">
                        @foreach ($estado['lista_avisos'] as $aviso)
                            <li class="text-texto-secundario">{{ $aviso }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @error('astrea')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror
            @error('total')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror
            @error('diferenciais.*')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror

            <form method="POST" action="{{ route('configuracoes.importacao-astrea.astrea.importar') }}" enctype="multipart/form-data" class="space-y-3" x-data="{ criar: false }">
                @csrf
                <div>
                    <label for="total" class="mb-1 block text-base font-medium">Backup total (.zip)</label>
                    <input id="total" name="total" type="file" accept=".zip" @disabled($emAndamento) class="block w-full text-base">
                    <p class="mt-1 text-base text-texto-secundario">Obrigatório só enquanto não houver base importada. Depois, envie apenas os diferenciais.</p>
                </div>
                <div>
                    <label for="diferenciais" class="mb-1 block text-base font-medium">Diferenciais (.zip, opcional)</label>
                    <input id="diferenciais" name="diferenciais[]" type="file" accept=".zip" multiple @disabled($emAndamento) class="block w-full text-base">
                </div>
                <div>
                    <label class="flex items-start gap-2 text-base">
                        <input type="checkbox" name="criar_usuarios" value="1" x-model="criar" @disabled($emAndamento) class="mt-1">
                        <span>Criar os usuários do Astrea antes de importar (quem já existe não muda)</span>
                    </label>
                </div>
                <div x-show="criar" x-cloak class="space-y-2 rounded-card bg-areia-clara p-3">
                    <p class="text-base text-texto-secundario">A senha padrão vale só para os usuários novos. Cada um cadastra o 2FA no primeiro acesso.</p>
                    @error('criar_usuarios')<p class="text-base text-red-700">{{ $message }}</p>@enderror
                    @error('senha_padrao')<p class="text-base text-red-700">{{ $message }}</p>@enderror
                    @error('senha_padrao_confirmacao')<p class="text-base text-red-700">{{ $message }}</p>@enderror
                    <input name="senha_padrao" type="password" autocomplete="new-password" placeholder="Senha padrão" @disabled($emAndamento)
                        class="block w-full rounded-pill bg-superficie px-3 py-2 text-base outline-none">
                    <input name="senha_padrao_confirmacao" type="password" autocomplete="new-password" placeholder="Repita a senha padrão" @disabled($emAndamento)
                        class="block w-full rounded-pill bg-superficie px-3 py-2 text-base outline-none">
                </div>
                <button type="submit" @disabled($emAndamento) class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto disabled:opacity-50"
                    onclick="return confirm('Importar os backups do Astrea? Registros já importados são atualizados, não duplicados.')">Enviar e importar</button>
            </form>
        </section>

        <section data-personalizavel="configuracoes.importacao_astrea.bloco_exportar_banco_do_holocron" class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Exportar banco do Holocron</h2>
            <p class="mb-4 text-base text-texto-secundario">Baixa um zip com todas as tabelas (um arquivo .jsonl por tabela) e um manifesto com as contagens. Contém dados de clientes: guarde no seu computador.</p>
            <div class="flex flex-wrap gap-2">
                <a data-personalizavel="configuracoes.importacao_astrea.botao_exportar_banco" href="{{ route('configuracoes.importacao-astrea.banco.exportar') }}" class="inline-block rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Exportar banco</a>
            </div>
            <h3 class="mb-1 mt-6 text-base font-semibold text-titulo">Exportação completa do sistema</h3>
            <p class="mb-4 text-base text-texto-secundario">Zip com o banco, o código, os arquivos do armazenamento e o .env, para instalar em outro servidor ou testar localmente. Contém dados de clientes e senhas: guarde no seu computador e não envie por canais abertos.</p>
            <a data-personalizavel="configuracoes.importacao_astrea.botao_exportar_sistema_completo" href="{{ route('configuracoes.importacao-astrea.sistema.exportar') }}" class="inline-block rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Exportar sistema completo</a>
        </section>

        <section data-personalizavel="configuracoes.importacao_astrea.bloco_limpar_banco_de_dados" class="rounded-card bg-superficie p-5 shadow-suave">
            <h2 class="mb-1 text-base font-semibold text-titulo">Limpar banco de dados</h2>
            <p class="mb-4 text-base text-texto-secundario">
                Apaga {{ count($tabelasLimpaveis) }} tabelas de dados (processos, contatos, financeiro, agenda, e-mails, importações) e todos os usuários, menos a sua conta.
                Mantém configurações, integrações (OneDrive, Google, e-mail), catálogos, modelos e dados do escritório. Não tem como desfazer: exporte antes.
            </p>
            @error('limpeza')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror
            @error('confirmacao')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror
            @error('backup')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('configuracoes.importacao-astrea.banco.limpar') }}" class="space-y-3">
                @csrf
                <label class="flex items-start gap-2 text-base">
                    <input type="checkbox" name="backup" value="1" class="mt-1" @disabled($emAndamento)>
                    <span>Já baixei a exportação do banco.</span>
                </label>
                <div>
                    <label for="confirmacao" class="mb-1 block text-base font-medium">Digite LIMPAR BANCO</label>
                    <input id="confirmacao" name="confirmacao" type="text" autocomplete="off" @disabled($emAndamento)
                        class="w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                </div>
                <button type="submit" @disabled($emAndamento) class="rounded-pill border border-borda bg-superficie px-4 py-2 text-base font-semibold text-titulo hover:bg-areia-clara disabled:opacity-50"
                    onclick="return confirm('Limpar o banco de dados? Essa ação não tem como desfazer.')">Limpar banco</button>
            </form>
        </section>
    </div>

    {{-- Dados por área: exportar, importar e limpar cada área --}}
    <section data-personalizavel="configuracoes.importacao_astrea.bloco_dados_por_area" class="mb-6 rounded-card bg-superficie p-5 shadow-suave">
        <h2 class="mb-1 text-base font-semibold text-titulo">Dados por área</h2>
        <p class="mb-4 text-base text-texto-secundario">
            Exporte, importe ou limpe só uma área. Importar exige área vazia. Limpar desliga as ligações de outras áreas (campos opcionais viram vazio) e recusa se alguma ligação obrigatória impedir.
        </p>
        @error('area')<p class="mb-3 text-base text-red-700">{{ $message }}</p>@enderror

        <div class="overflow-x-auto">
            <table class="lista-cartoes w-full text-base">
                <thead>
                    <tr class="text-left text-texto-secundario">
                        <th class="px-3 py-2 font-medium">Área</th>
                        <th class="px-3 py-2 text-right font-medium">Registros</th>
                        <th class="px-3 py-2 font-medium">Exportar</th>
                        <th class="px-3 py-2 font-medium">Importar</th>
                        <th class="px-3 py-2 font-medium">Limpar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($areas as $area)
                        <tr class="hover:bg-areia-clara">
                            <td class="px-3 py-3 font-medium text-titulo">{{ $area['rotulo'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($area['registros'], 0, ',', '.') }}</td>
                            <td class="px-3 py-3">
                                <a href="{{ route('configuracoes.importacao-astrea.areas.exportar', $area['chave']) }}" class="rounded-pill bg-areia-clara px-3 py-1 text-base font-medium text-acento-forte">Exportar</a>
                            </td>
                            <td class="px-3 py-3">
                                <details>
                                    <summary class="cursor-pointer rounded-pill bg-areia-clara px-3 py-1 text-base font-medium text-acento-forte">Importar</summary>
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.areas.importar', $area['chave']) }}" enctype="multipart/form-data" class="mt-2 space-y-2"
                                        data-pergunta="Importar o arquivo para {{ $area['rotulo'] }}? A área precisa estar vazia." onsubmit="return confirm(this.dataset.pergunta)">
                                        @csrf
                                        <input type="file" name="arquivo" accept=".zip" required class="block w-full text-base">
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo hover:bg-acento-texto">Importar</button>
                                    </form>
                                </details>
                            </td>
                            <td class="px-3 py-3">
                                <details>
                                    <summary class="cursor-pointer rounded-pill border border-borda bg-superficie px-3 py-1 text-base font-medium text-titulo">Limpar</summary>
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.areas.limpar', $area['chave']) }}" class="mt-2 space-y-2">
                                        @csrf
                                        <label class="flex items-start gap-2 text-base">
                                            <input type="checkbox" name="backup" value="1" class="mt-0.5">
                                            <span>Já baixei a exportação desta área.</span>
                                        </label>
                                        <input type="text" name="confirmacao" placeholder="Digite LIMPAR" autocomplete="off" class="w-full rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        <button type="submit" class="rounded-pill border border-borda bg-superficie px-3 py-1 text-base font-semibold text-titulo hover:bg-areia-clara"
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

</x-layouts.app>
