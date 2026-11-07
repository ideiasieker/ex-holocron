<x-layouts.app titulo="Relatório do Authenticator">
    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>Uso dos códigos nos últimos {{ $dias }} dias: quem gerou e quem copiou cada código. Os códigos não aparecem aqui.</p>
    </div>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        @if ($linhas->isEmpty())
            <p class="text-base text-texto-secundario">Nenhum uso registrado no período.</p>
        @else
            <div class="overflow-x-auto">
                <table class="lista-cartoes w-full text-left text-base">
                    <thead class="text-texto-suave">
                        <tr>
                            <th class="py-2 pr-4 font-medium">Conta</th>
                            <th class="py-2 pr-4 font-medium">Usuário</th>
                            <th class="py-2 pr-4 font-medium">Gerados</th>
                            <th class="py-2 pr-4 font-medium">Copiados</th>
                            <th class="py-2 pr-4 font-medium">Último uso</th>
                            <th class="py-2 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($linhas as $linha)
                            <tr class="hover:bg-areia-clara/60">
                                <td class="py-2 pr-4">{{ $linha['conta'] }}</td>
                                <td class="py-2 pr-4">{{ $linha['usuario'] }}</td>
                                <td class="py-2 pr-4">{{ $linha['gerados'] }}</td>
                                <td class="py-2 pr-4">{{ $linha['copiados'] }}</td>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($linha['ultimo_uso'])->format('d/m/Y H:i') }}</td>
                                <td class="py-2">{{ $linha['ip'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
