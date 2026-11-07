@php
    $dataBr = fn (?string $data): ?string => filled($data) ? \Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : null;
    $rotuloStatus = ['na_fila' => 'Na fila', 'consultando' => 'Consultando', 'pronto' => 'Pronto', 'erro' => 'Erro', 'fora_do_filtro' => 'Fora do tribunal escolhido', 'pausado' => 'Pausado (limite do DataJud)'];
@endphp

<x-layouts.app titulo="Consulta em lote">
    @unless ($concluido)
        <meta http-equiv="refresh" content="5">
    @endunless

    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>
            @if ($concluido)
                Consulta concluída. Nada foi gravado: o cadastro só acontece quando você confirma em "Cadastrar processo".
            @else
                Consultando os números em segundo plano. Esta página atualiza sozinha a cada 5 segundos.
            @endif
        </p>
        <p class="mt-2"><a href="{{ route('processos.consulta') }}" class="font-medium text-titulo hover:underline">Nova consulta</a></p>
    </div>

    @include('processos.partes.consulta-resultados')

    <section class="mt-8 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Minhas consultas</h2>
        @if ($consultas->isEmpty())
            <p class="text-base text-texto-secundario">Nenhuma consulta feita ainda.</p>
        @else
            <ul class="divide-y divide-borda text-base">
                @foreach ($consultas as $consulta)
                    <li class="flex flex-wrap justify-between gap-2 py-2">
                        <a href="{{ route('processos.consulta.lote', $consulta->codigo_publico) }}" class="text-titulo hover:underline">
                            Consulta de {{ $consulta->created_at->format('d/m/Y H:i') }} ({{ count($consulta->itens) }} número(s))
                        </a>
                        <span class="text-texto-suave">{{ $consulta->status === 'concluida' ? 'Concluída' : 'Em andamento' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
