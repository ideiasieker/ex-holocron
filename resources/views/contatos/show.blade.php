@php
    $pf = $contato->tipo_pessoa === \App\Enums\TipoPessoa::Fisica;
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $abas = [
        'informacoes' => 'Informações',
        'atendimentos' => 'Atendimentos ('.$atendimentos->count().')',
        'processos' => 'Processos ('.$processos->count().')',
        'documentos' => 'Documentos',
        'notificacoes' => 'Notificações ('.$notificacoes->count().')',
    ];
@endphp

<x-layouts.app :titulo="$contato->nome">
    <p class="mb-4 text-base"><span class="text-texto-secundario">Palavra de segurança:</span>
        <strong class="text-titulo">{{ \App\Services\PalavrasSeguranca::doContato($contato)?->palavra ?? 'será gerada com o primeiro contrato' }}</strong></p>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span @class([
            'rounded-pill px-3 py-1 text-base font-medium',
            'bg-acento-suave text-titulo' => $contato->eCliente(),
            'bg-superficie' => ! $contato->eCliente(),
        ])>{{ $contato->perfil->rotulo() }}</span>
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">{{ $contato->tipo_pessoa->rotulo() }}</span>
        @unless ($contato->ativo)
            <span class="rounded-pill bg-areia px-3 py-1 text-base">Inativo</span>
        @endunless
        @if ($contato->falecido)
            <span class="rounded-pill bg-areia px-3 py-1 text-base">Falecido{{ $contato->data_obito ? ' em '.$contato->data_obito->format('d/m/Y') : '' }}</span>
        @endif
        @if (blank($contato->cpf_cnpj))
            <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Sem {{ $pf ? 'CPF' : 'CNPJ' }}</span>
        @endif

        <div class="ml-auto flex flex-wrap gap-2">
            @can('contatos.editar')
                <a href="{{ route('contatos.edit', $contato) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endcan
            @can('contatos.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('contatos.destroy', $contato) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base text-texto">O contato sai das listas, mas continua nos registros ligados a ele. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir contato</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror


@can('financeiro.acessar')
    @php($lancamentosDoCliente = \App\Models\Lancamento::query()->where('contato_id', $contato->id)->orderBy('data_vencimento')->get())
    @php($formasPagamento = \App\Models\MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get())
    <div class="mb-6">@include('financeiro.partes.baixas', ['lancamentos' => $lancamentosDoCliente, 'formas' => $formasPagamento])</div>
@endcan
    <div x-data="{ aba: 'informacoes' }">
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Abas da ficha">
            @foreach ($abas as $chave => $titulo)
                <button
                    type="button"
                    @click="aba = '{{ $chave }}'"
                    :class="aba === '{{ $chave }}' ? 'bg-ativo font-medium text-white' : 'bg-superficie text-texto hover:bg-acento-suave'"
                    class="rounded-pill px-4 py-2 text-base"
                >{{ $titulo }}</button>
            @endforeach
        </nav>

        {{-- Informações: pessoais, complementares e documentação --}}
        <div x-show="aba === 'informacoes'" class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Informações pessoais</h2>
                <div class="mb-6 flex flex-wrap items-center gap-4">
                    @if ($contato->foto_caminho)
                        <img src="{{ route('contatos.foto.show', $contato) }}" alt="Foto de {{ $contato->nome }}" class="h-24 w-24 rounded-card object-cover">
                    @endif
                    <form method="POST" action="{{ route('contatos.foto.store', $contato) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="text-base" aria-label="Foto do contato">
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Enviar foto (até 2 MB)</button>
                    </form>
                    @if ($contato->foto_caminho)
                        <form method="POST" action="{{ route('contatos.foto.destroy', $contato) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-pill px-4 py-2 text-base text-texto-secundario hover:underline">Remover foto</button>
                        </form>
                    @endif
                </div>

                <dl class="grid gap-4 sm:grid-cols-2">
                    {!! $dado($pf ? 'CPF' : 'CNPJ', $contato->cpfCnpjFormatado()) !!}
                    @if ($pf)
                        {!! $dado('Tratamento', $contato->tratamento?->nome) !!}
                        {!! $dado('Empresas', $contato->empresas->pluck('nome')->implode(' · ') ?: null) !!}
                    @else
                        {!! $dado('Nome fantasia', $contato->nome_fantasia) !!}
                        {!! $dado('Atividade econômica', $contato->atividade_economica) !!}
                    @endif
                    {!! $dado('Origem', $contato->origem?->rotulo()) !!}
                    {!! $dado('Indicado por', $contato->indicadoPor?->nome) !!}
                    {!! $dado('Responsáveis no escritório', $contato->responsaveis->pluck('name')->implode(' · ') ?: $contato->responsavel?->name) !!}
                    {!! $dado('Código da pasta', $contato->codigo_pasta) !!}
                </dl>

                @if (! $pf && $contato->pessoasDeContato->isNotEmpty())
                    <h3 class="mb-2 mt-6 text-base font-semibold">Pessoas de contato</h3>
                    <ul class="space-y-1 text-base">
                        @foreach ($contato->pessoasDeContato as $pessoa)
                            <li><a href="{{ route('contatos.show', $pessoa) }}" class="text-titulo hover:underline">{{ $pessoa->nome }}</a></li>
                        @endforeach
                    </ul>
                @endif

                @if (filled($contato->observacoes))
                    <h3 class="mb-1 mt-6 text-base font-semibold">Observações</h3>
                    <p class="whitespace-pre-line text-base">{{ $contato->observacoes }}</p>
                @endif
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Telefones, e-mails e endereços</h2>

                <h3 class="mb-1 text-base text-texto-secundario">Telefones</h3>
                <ul class="mb-4 space-y-1 text-base">
                    @forelse ($contato->telefones as $telefone)
                        <li>
                            {{ $telefone->numeroFormatado() }}
                            @if ($telefone->descricao) <span class="text-texto-secundario">· {{ $telefone->descricao }}</span> @endif
                            @if ($telefone->whatsapp)
                                <a href="https://wa.me/55{{ $telefone->numero }}" target="_blank" rel="noopener" title="Abrir no WhatsApp" aria-label="Abrir no WhatsApp" class="ml-1 inline-flex align-middle text-[#25D366] hover:opacity-80"><x-icone nome="whatsapp-marca" /></a>
                            @endif
                            @if ($telefone->principal) <span class="ml-1 rounded-pill bg-acento-suave px-2 text-base text-titulo">principal</span> @endif
                        </li>
                    @empty
                        <li class="text-texto-suave">—</li>
                    @endforelse
                </ul>

                <h3 class="mb-1 text-base text-texto-secundario">E-mails</h3>
                <ul class="mb-4 space-y-1 text-base">
                    @forelse ($contato->emails as $email)
                        <li>
                            <a href="mailto:{{ $email->email }}" class="text-titulo hover:underline">{{ $email->email }}</a>
                            @if ($email->descricao) <span class="text-texto-secundario">· {{ $email->descricao }}</span> @endif
                            @if ($email->principal) <span class="ml-1 rounded-pill bg-acento-suave px-2 text-base text-titulo">principal</span> @endif
                        </li>
                    @empty
                        <li class="text-texto-suave">—</li>
                    @endforelse
                </ul>

                <h3 class="mb-1 text-base text-texto-secundario">Endereços</h3>
                <ul class="space-y-1 text-base">
                    @forelse ($contato->enderecos as $endereco)
                        <li>
                            {{ $endereco->emUmaLinha() }}
                            @if ($endereco->descricao) <span class="text-texto-secundario">· {{ $endereco->descricao }}</span> @endif
                            @if ($endereco->principal) <span class="ml-1 rounded-pill bg-acento-suave px-2 text-base text-titulo">principal</span> @endif
                        </li>
                    @empty
                        <li class="text-texto-suave">—</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Informações complementares</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    @if ($pf)
                        {!! $dado('Data de nascimento', $contato->data_nascimento?->format('d/m/Y')) !!}
                        {!! $dado('Profissão', $contato->profissao) !!}
                        {!! $dado('Estado civil', $contato->estado_civil?->rotulo()) !!}
                        {!! $dado('Nacionalidade', $contato->nacionalidade) !!}
                        {!! $dado('Naturalidade', $contato->naturalidade) !!}
                        {!! $dado('Nome da mãe', $contato->nome_mae) !!}
                        {!! $dado('Nome do pai', $contato->nome_pai) !!}
                    @endif
                    {!! $dado('Banco', $contato->banco) !!}
                    {!! $dado('Agência e conta', collect([$contato->agencia, $contato->conta])->filter()->implode(' / ')) !!}
                    {!! $dado('Chave Pix', $contato->chave_pix ? $contato->tipo_chave_pix?->rotulo().': '.$contato->chave_pix : null) !!}
                    @if ($contato->falecido)
                        {!! $dado('Data do óbito', $contato->data_obito?->format('d/m/Y')) !!}
                        <div>
                            <dt class="text-base text-texto-secundario">Responsável pelo espólio</dt>
                            <dd class="text-base">
                                @if ($contato->responsavelEspolio)
                                    <a href="{{ route('contatos.show', $contato->responsavelEspolio) }}" class="text-titulo hover:underline">{{ $contato->responsavelEspolio->nome }}</a>
                                @else
                                    <span class="text-texto-suave">—</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($pf)
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-4 font-semibold text-titulo">Documentação</h2>
                    <dl class="grid gap-4 sm:grid-cols-2">
                        {!! $dado('RG', collect([$contato->rg, $contato->rg_orgao_emissor])->filter()->implode(' · ')) !!}
                        {!! $dado('CTPS', $contato->ctps) !!}
                        {!! $dado('PIS', $contato->pis) !!}
                        {!! $dado('Título de eleitor', $contato->titulo_eleitor) !!}
                        {!! $dado('CNH', $contato->cnh) !!}
                        {!! $dado('Passaporte', $contato->passaporte) !!}
                        {!! $dado('Certificado de reservista', $contato->certificado_reservista) !!}
                    </dl>
                </section>
            @endif
        </div>

        {{-- Atendimentos --}}
        <section x-show="aba === 'atendimentos'" x-cloak class="space-y-2">
            @can('atendimento.criar')
                <div class="flex justify-end">
                    <a href="{{ route('atendimentos.create', ['contato' => $contato->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo atendimento</a>
                </div>
            @endcan
            @forelse ($atendimentos as $atendimento)
                <a href="{{ route('atendimentos.show', $atendimento) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <p class="font-medium">{{ $atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }} · {{ $atendimento->modalidade->rotulo() }}</p>
                    <p class="text-base text-texto-secundario">{{ \Illuminate\Support\Str::limit($atendimento->descricao, 160) }}</p>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum atendimento.</p>
            @endforelse
        </section>


        {{-- Processos --}}
        <section x-show="aba === 'processos'" x-cloak class="space-y-2">
            @can('processos.criar')
                <div class="flex justify-end">
                    <a href="{{ route('processos.create', ['contato' => $contato->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo processo</a>
                </div>
            @endcan
            @forelse ($processos as $processo)
                <a href="{{ route('processos.show', $processo) }}" class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $processo->numeroCnjFormatado() ?? 'Extrajudicial' }}</p>
                        <p class="text-base text-texto-secundario">{{ $processo->tipo_acao }}</p>
                    </div>
                    <span class="text-base text-texto-secundario">{{ $qualificacoes[$processo->pivot->qualificacao_id] ?? '' }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $processo->situacao->rotulo() }}</span>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum processo.</p>
            @endforelse
        </section>

        {{-- Documentos --}}
        <section x-show="aba === 'documentos'" x-cloak>
            <div class="rounded-card bg-superficie p-6 shadow-suave">
                <p class="mb-4 text-base text-texto-secundario">Os documentos ficam na pasta do cliente no OneDrive{{ $contato->codigo_pasta ? ' ('.$contato->codigo_pasta.')' : '' }}.</p>
                @can('documentos.acessar')
                    <a href="{{ route('arquivos.index', ['contato' => $contato->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="pasta" pequeno class="inline align-[-0.15em]" /> Abrir a pasta do cliente</a>
                @endcan
                @can('documentos.criar')
                    @php($declaracoes = \App\Models\ModeloDocumento::query()->where('ativo', true)->whereIn('tipo', ['hipossuficiencia', 'residencia'])->orderBy('nome')->get())
                    @if ($declaracoes->isNotEmpty())
                        <div class="mt-6 border-t border-borda pt-4">
                            <h3 class="mb-2 font-semibold text-titulo">Declarações do cliente</h3>
                            <p class="mb-3 text-base text-texto-secundario">Geradas com os dados do cliente e guardadas na pasta Documentos. Não geram cobrança.</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($declaracoes as $declaracao)
                                    <form method="POST" action="{{ route('contatos.declaracoes.gerar', [$contato, $declaracao]) }}">
                                        @csrf
                                        <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base text-titulo hover:bg-acento-suave">{{ $declaracao->nome }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endcan
            </div>
        </section>

        {{-- Notificações --}}
        <section x-show="aba === 'notificacoes'" x-cloak class="space-y-2">
            @forelse ($notificacoes as $notificacao)
                <article class="rounded-card bg-superficie p-4 shadow-suave">
                    <p class="font-medium">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</p>
                    <p class="text-base">{{ $notificacao->data['mensagem'] ?? '' }}</p>
                    <p class="mt-1 text-base text-texto-secundario">{{ $notificacao->created_at->format('d/m/Y H:i') }}</p>
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma notificação sua sobre este contato.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
