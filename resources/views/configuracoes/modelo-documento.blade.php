<x-layouts.app :titulo="'Modelo: '.$modelo->nome">
    @php
        $campo = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
        $rotulosModulo = ['cliente' => 'Cliente', 'processo' => 'Processo', 'contrato' => 'Contrato', 'atendimento' => 'Atendimento', 'advogado' => 'Advogado responsável', 'escritorio' => 'Escritório', 'data' => 'Data'];
        $rotulosTipo = ['contrato' => 'Contrato', 'procuracao' => 'Procuração', 'hipossuficiencia' => 'Declaração de hipossuficiência', 'residencia' => 'Declaração de residência'];
    @endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <p class="mb-4"><a href="{{ route('configuracoes.modelos-documento.index') }}" class="text-base text-titulo hover:underline">← Modelos de documento</a></p>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">{{ $modelo->nome }}</h2>
        <p class="mb-4 text-base text-texto-secundario">
            Tipo: {{ $rotulosTipo[$modelo->tipo] ?? $modelo->tipo }} · Arquivo: {{ $modelo->nome_arquivo }} · {{ $modelo->ativo ? 'Ativo' : 'Inativo' }}
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('configuracoes.modelos-documento.baixar', $modelo) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Baixar o .docx atual</a>
        </div>
        <p class="mt-4 text-base text-texto-secundario">
            Para editar: baixe o .docx, altere no Word (o timbre, a paginação e a fonte ficam como estiverem no arquivo) e envie a versão nova abaixo. O sistema guarda o arquivo como você enviou.
            Fonte padrão: Courier New, tamanho 12 no mínimo; tamanhos maiores são aceitos.
        </p>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Enviar versão editada</h2>
        <form method="POST" action="{{ route('configuracoes.modelos-documento.substituir', $modelo) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-base">Arquivo .docx
                <input type="file" name="arquivo" accept=".docx" required class="block text-base">
            </label>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar versão</button>
        </form>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Campos disponíveis (tags)</h2>
        <p class="mb-4 text-base text-texto-secundario">Escreva a tag entre chaves no .docx, como <code class="rounded bg-areia-clara px-1">{{ '{' }}cliente.nome{{ '}' }}</code>. Os valores são preenchidos na geração.</p>
        @foreach ($camposPorModulo as $modulo => $campos)
            <h3 class="mb-2 mt-4 font-semibold text-titulo">{{ $rotulosModulo[$modulo] ?? $modulo }}</h3>
            <ul class="divide-y divide-borda text-base">
                @foreach ($campos as $tag => $descricao)
                    <li class="flex flex-wrap gap-2 py-2"><code class="rounded bg-areia-clara px-1">{{ '{' }}{{ $tag }}{{ '}' }}</code> <span class="text-texto-secundario">{{ $descricao }}</span></li>
                @endforeach
            </ul>
        @endforeach
        <p class="mt-4 text-base text-texto-secundario">Contrato: a tabela de pagamento (parcelas) usa as tags de linha <code class="rounded bg-areia-clara px-1">parc_numero</code>, <code class="rounded bg-areia-clara px-1">parc_descricao</code> e <code class="rounded bg-areia-clara px-1">parc_valor</code>.</p>
    </section>
</x-layouts.app>
