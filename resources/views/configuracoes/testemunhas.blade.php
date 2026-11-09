<x-layouts.app titulo="Testemunhas">
    @php $campo = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <p class="mb-4 text-base text-texto-secundario">
        Os contratos têm duas testemunhas. Marque quem pode ser testemunha e envie a assinatura em PNG de cada um; a assinatura fica em área privada do sistema.
    </p>

    <section class="mb-6 overflow-x-auto rounded-card bg-superficie p-4 shadow-suave">
        <table class="w-full text-base">
            <thead>
                <tr class="border-b border-borda text-left text-texto-secundario">
                    <th scope="col" class="py-2 pr-2 font-medium">Usuário</th>
                    <th scope="col" class="py-2 pr-2 font-medium">Testemunha</th>
                    <th scope="col" class="py-2 pr-2 font-medium">Assinatura</th>
                    <th scope="col" class="py-2 font-medium">Enviar assinatura (PNG)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @foreach ($usuarios as $usuario)
                    <tr class="hover:bg-areia-clara">
                        <td class="py-2 pr-2 font-medium text-titulo">{{ $usuario->name }}</td>
                        <td colspan="3" class="py-2">
                            <form method="POST" action="{{ route('configuracoes.testemunhas.usuario', $usuario) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-4">
                                @csrf
                                <label class="flex items-center gap-2"><input type="checkbox" name="testemunha" value="1" @checked($usuario->testemunha) class="accent-acento-forte"> Pode ser testemunha</label>
                                <span class="text-texto-secundario">{{ $usuario->assinatura_caminho ? 'Assinatura cadastrada' : 'Sem assinatura' }}</span>
                                <input type="file" name="assinatura" accept="image/png" class="text-base">
                                <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Testemunhas padrão dos contratos</h2>
        <p class="mb-4 text-base text-texto-secundario">Na geração, o responsável pode trocar por outras testemunhas marcadas acima.</p>
        <form method="POST" action="{{ route('configuracoes.testemunhas.padrao') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            @foreach ([0, 1] as $posicao)
                <label class="text-base">Testemunha {{ $posicao + 1 }}
                    <select name="testemunhas[]" required class="{{ $campo }}">
                        <option value="">Escolha</option>
                        @foreach ($usuarios->where('testemunha', true) as $usuario)
                            <option value="{{ $usuario->id }}" @selected(($padrao[$posicao] ?? null) === $usuario->id)>{{ $usuario->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar padrão</button>
        </form>
    </section>
</x-layouts.app>
