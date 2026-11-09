{{-- Editor WYSIWYG de e-mail (TipTap). Grava HTML no campo $name; o servidor limpa o conteúdo ao salvar (D62 para imagens). --}}
@props(['name', 'value' => '', 'variaveis' => []])
@php
    $botao = 'inline-flex items-center gap-1 rounded-pill px-2 py-1 text-base text-titulo hover:bg-acento-suave';
    $campo = 'rounded-pill bg-superficie px-3 py-1 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $cores = ['#1f1f1f' => 'Preto', '#6f6a32' => 'Oliva', '#8a8444' => 'Oliva claro', '#a0522d' => 'Terracota', '#2f4f4f' => 'Verde escuro', '#555555' => 'Cinza'];
@endphp
<div x-data="editorEmail(@js((string) $value), @js(route('configuracoes.disparos.imagens.enviar')), @js(csrf_token()))" x-init="init()" class="rounded-card bg-areia-clara">
    <div class="flex flex-wrap items-center gap-1 border-b border-borda p-2" role="toolbar" aria-label="Formatação do e-mail">
        <button type="button" class="{{ $botao }}" title="Título 1" aria-label="Título 1" @click="comando('h1')"><x-icone nome="ed-titulo-1" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Título 2" aria-label="Título 2" @click="comando('h2')"><x-icone nome="ed-titulo-2" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Título 3" aria-label="Título 3" @click="comando('h3')"><x-icone nome="ed-titulo-3" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Negrito" aria-label="Negrito" @click="comando('negrito')"><x-icone nome="ed-negrito" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Itálico" aria-label="Itálico" @click="comando('italico')"><x-icone nome="ed-italico" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Sublinhado" aria-label="Sublinhado" @click="comando('sublinhado')"><x-icone nome="ed-sublinhado" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Riscado" aria-label="Riscado" @click="comando('riscado')"><x-icone nome="ed-riscado" pequeno /></button>
        <span class="mx-1 h-5 w-px bg-borda" aria-hidden="true"></span>
        <button type="button" class="{{ $botao }}" title="Lista com marcadores" aria-label="Lista com marcadores" @click="comando('lista')"><x-icone nome="ed-lista" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Lista numerada" aria-label="Lista numerada" @click="comando('numerada')"><x-icone nome="ed-numerada" pequeno /></button>
        <span class="mx-1 h-5 w-px bg-borda" aria-hidden="true"></span>
        <button type="button" class="{{ $botao }}" title="Alinhar à esquerda" aria-label="Alinhar à esquerda" @click="comando('alinharEsquerda')"><x-icone nome="ed-esquerda" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Centralizar" aria-label="Centralizar" @click="comando('alinharCentro')"><x-icone nome="ed-centro" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Alinhar à direita" aria-label="Alinhar à direita" @click="comando('alinharDireita')"><x-icone nome="ed-direita" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Justificar" aria-label="Justificar" @click="comando('justificar')"><x-icone nome="ed-justificado" pequeno /></button>
        <span class="mx-1 h-5 w-px bg-borda" aria-hidden="true"></span>
        <button type="button" class="{{ $botao }}" title="Separador" aria-label="Separador" @click="comando('separador')"><x-icone nome="ed-separador" pequeno /></button>
        <label class="{{ $botao }}" title="Cor do texto"><x-icone nome="ed-cor" pequeno />
            <span class="sr-only">Cor do texto</span>
            <select class="{{ $campo }}" @change="corTexto($event.target.value)">
                <option value="">Padrão</option>
                @foreach ($cores as $hex => $nome)
                    <option value="{{ $hex }}">{{ $nome }}</option>
                @endforeach
            </select>
        </label>
        <label class="{{ $botao }}" title="Tamanho do texto"><x-icone nome="ed-tamanho" pequeno />
            <span class="sr-only">Tamanho do texto</span>
            <select class="{{ $campo }}" @change="tamanhoTexto($event.target.value)">
                <option value="">Padrão</option>
                <option value="12px">Pequeno</option>
                <option value="16px">Normal</option>
                <option value="20px">Grande</option>
                <option value="26px">Muito grande</option>
            </select>
        </label>
        <span class="mx-1 h-5 w-px bg-borda" aria-hidden="true"></span>
        <button type="button" class="{{ $botao }}" title="Desfazer" aria-label="Desfazer" @click="comando('desfazer')"><x-icone nome="ed-desfazer" pequeno /></button>
        <button type="button" class="{{ $botao }}" title="Refazer" aria-label="Refazer" @click="comando('refazer')"><x-icone nome="ed-refazer" pequeno /></button>
    </div>
    <div class="flex flex-wrap items-center gap-1 border-b border-borda p-2 text-base">
        <button type="button" class="{{ $botao }}" title="Inserir tabela 3×3" aria-label="Inserir tabela 3×3" @click="comando('tabela')"><x-icone nome="ed-tabela" pequeno /> Tabela</button>
        <button type="button" class="{{ $botao }}" title="Adicionar linha" aria-label="Adicionar linha" @click="comando('linhaAbaixo')"><x-icone nome="ed-linha" pequeno /> Linha</button>
        <button type="button" class="{{ $botao }}" title="Adicionar coluna" aria-label="Adicionar coluna" @click="comando('colunaDepois')"><x-icone nome="ed-coluna" pequeno /> Coluna</button>
        <button type="button" class="{{ $botao }}" title="Apagar tabela" aria-label="Apagar tabela" @click="comando('apagarTabela')"><x-icone nome="ed-apagar-tabela" pequeno /> Apagar tabela</button>
        <span class="mx-1 h-5 w-px bg-borda" aria-hidden="true"></span>
        <label class="{{ $botao }}"><x-icone nome="ed-link" pequeno />
            <span class="sr-only">Endereço do link</span>
            <input type="text" x-model="linkUrl" placeholder="https://... ou mailto:" class="{{ $campo }} w-64">
        </label>
        <button type="button" class="{{ $botao }}" @click="aplicarLink()">Aplicar link</button>
    </div>
    <div x-ref="area" class="min-h-48 px-3 py-2 text-base [&_.ProseMirror]:min-h-48 [&_.ProseMirror]:outline-none [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:font-semibold [&_hr]:my-4 [&_hr]:border-borda [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_img]:my-2 [&_img]:max-w-full [&_img]:rounded-card [&_p]:mb-2 [&_table]:my-2 [&_table]:w-full [&_td]:border [&_td]:border-borda [&_td]:p-1 [&_th]:border [&_th]:border-borda [&_th]:p-1 [&_th]:font-semibold [&_a]:text-acento-texto [&_a]:underline"></div>
    <input type="hidden" name="{{ $name }}" :value="html">
    <div class="flex flex-wrap items-center gap-2 border-t border-borda p-2 text-base">
        <label class="{{ $botao }}" title="Enviar imagem do computador"><x-icone nome="ed-imagem" pequeno />
            <span>Imagem do computador</span>
            <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" @change="enviarImagemDoComputador($event)" class="sr-only">
        </label>
        <span x-show="enviandoImagem" class="text-texto-secundario">Enviando…</span>
        <label class="flex items-center gap-2 text-texto-secundario">ou endereço https
            <input type="url" x-model="imagemUrl" placeholder="https://..." class="{{ $campo }} w-56">
        </label>
        <button type="button" class="{{ $botao }}" @click="inserirImagemPorEndereco()"><x-icone nome="ed-imagem" pequeno /> Inserir por endereço</button>
        <p x-show="erroImagem" x-text="erroImagem" class="w-full text-red-700" role="alert"></p>
        <button type="button" class="{{ $botao }} ml-auto" @click="visualizando = true"><x-icone nome="ed-visualizar" pequeno /> Visualizar e-mail</button>
    </div>
    @if ($variaveis !== [])
        <div class="flex flex-wrap items-center gap-2 border-t border-borda p-2 text-base">
            <span class="text-texto-secundario">Variáveis:</span>
            @foreach ($variaveis as $variavel => $descricao)
                <button type="button" class="{{ $botao }}" title="{{ $descricao }}" @click="inserirTexto(@js($variavel))"><code>{{ $variavel }}</code></button>
            @endforeach
        </div>
    @endif

    <div x-show="visualizando" x-cloak role="dialog" aria-modal="true" aria-label="Visualização do e-mail" class="fixed inset-0 z-50 flex items-center justify-center bg-areia-clara/80 p-4" @keydown.escape.window="visualizando = false" @click.self="visualizando = false">
        <div class="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold text-titulo">Visualização (variáveis com exemplo)</h2>
                <button type="button" class="{{ $botao }}" title="Fechar" aria-label="Fechar" @click="visualizando = false"><x-icone nome="fechar" pequeno /> Fechar</button>
            </div>
            <div class="rounded-card bg-white p-4 text-base text-[#1f1f1f] [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h2]:text-lg [&_h2]:font-semibold [&_hr]:my-4 [&_img]:max-w-full [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_table]:w-full [&_td]:border [&_td]:p-1 [&_th]:border [&_th]:p-1" x-html="htmlDeExemplo()"></div>
        </div>
    </div>
</div>
