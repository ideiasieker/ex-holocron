{{-- Editor WYSIWYG de e-mail (TipTap). Grava HTML no campo $name; o servidor limpa o conteúdo ao salvar (D62 para imagens). --}}
@props(['name', 'value' => '', 'variaveis' => []])
@php
    $botao = 'rounded-pill px-3 py-1 text-base text-titulo hover:bg-acento-suave';
    $campo = 'rounded-pill bg-superficie px-3 py-1 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $cores = ['#1f1f1f' => 'Preto', '#6f6a32' => 'Oliva', '#8a8444' => 'Oliva claro', '#a0522d' => 'Terracota', '#2f4f4f' => 'Verde escuro', '#555555' => 'Cinza'];
@endphp
<div x-data="editorEmail(@js((string) $value), @js(route('configuracoes.disparos.imagens.enviar')), @js(csrf_token()))" x-init="init()" class="rounded-card bg-areia-clara">
    <div class="flex flex-wrap items-center gap-1 border-b border-borda p-2" role="toolbar" aria-label="Formatação do e-mail">
        <button type="button" class="{{ $botao }}" @click="comando('h1')">Título 1</button>
        <button type="button" class="{{ $botao }}" @click="comando('h2')">Título 2</button>
        <button type="button" class="{{ $botao }}" @click="comando('h3')">Título 3</button>
        <button type="button" class="{{ $botao }} font-bold" @click="comando('negrito')" aria-label="Negrito">N</button>
        <button type="button" class="{{ $botao }} italic" @click="comando('italico')" aria-label="Itálico">I</button>
        <button type="button" class="{{ $botao }} underline" @click="comando('sublinhado')" aria-label="Sublinhado">S</button>
        <button type="button" class="{{ $botao }} line-through" @click="comando('riscado')" aria-label="Riscado">R</button>
        <button type="button" class="{{ $botao }}" @click="comando('lista')">Lista</button>
        <button type="button" class="{{ $botao }}" @click="comando('numerada')">Numerada</button>
        <button type="button" class="{{ $botao }}" @click="comando('alinharEsquerda')">Esquerda</button>
        <button type="button" class="{{ $botao }}" @click="comando('alinharCentro')">Centro</button>
        <button type="button" class="{{ $botao }}" @click="comando('alinharDireita')">Direita</button>
        <button type="button" class="{{ $botao }}" @click="comando('justificar')">Justificado</button>
        <button type="button" class="{{ $botao }}" @click="comando('separador')">Separador</button>
        <label class="flex items-center gap-1 text-base text-texto-secundario">Cor
            <select class="{{ $campo }}" @change="corTexto($event.target.value)">
                <option value="">Padrão</option>
                @foreach ($cores as $hex => $nome)
                    <option value="{{ $hex }}">{{ $nome }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-1 text-base text-texto-secundario">Tamanho
            <select class="{{ $campo }}" @change="tamanhoTexto($event.target.value)">
                <option value="">Padrão</option>
                <option value="12px">Pequeno</option>
                <option value="16px">Normal</option>
                <option value="20px">Grande</option>
                <option value="26px">Muito grande</option>
            </select>
        </label>
        <button type="button" class="{{ $botao }}" @click="comando('desfazer')">Desfazer</button>
        <button type="button" class="{{ $botao }}" @click="comando('refazer')">Refazer</button>
    </div>
    <div class="flex flex-wrap items-center gap-2 border-b border-borda p-2 text-base">
        <span class="text-texto-secundario">Tabela:</span>
        <button type="button" class="{{ $botao }}" @click="comando('tabela')">Inserir tabela 3×3</button>
        <button type="button" class="{{ $botao }}" @click="comando('linhaAbaixo')">Linha</button>
        <button type="button" class="{{ $botao }}" @click="comando('colunaDepois')">Coluna</button>
        <button type="button" class="{{ $botao }}" @click="comando('apagarTabela')">Apagar tabela</button>
        <span class="ml-2 text-texto-secundario">Link:</span>
        <input type="text" x-model="linkUrl" placeholder="https://... ou mailto:" class="{{ $campo }} w-64">
        <button type="button" class="{{ $botao }}" @click="aplicarLink()">Aplicar link</button>
    </div>
    <div x-ref="area" class="min-h-48 px-3 py-2 text-base [&_.ProseMirror]:min-h-48 [&_.ProseMirror]:outline-none [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:font-semibold [&_hr]:my-4 [&_hr]:border-borda [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_img]:my-2 [&_img]:max-w-full [&_img]:rounded-card [&_p]:mb-2 [&_table]:my-2 [&_table]:w-full [&_td]:border [&_td]:border-borda [&_td]:p-1 [&_th]:border [&_th]:border-borda [&_th]:p-1 [&_th]:font-semibold [&_a]:text-acento-texto [&_a]:underline"></div>
    <input type="hidden" name="{{ $name }}" :value="html">
    <div class="flex flex-wrap items-end gap-3 border-t border-borda p-2 text-base">
        <label class="flex items-center gap-2 text-texto-secundario">Imagem do computador
            <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" @change="enviarImagemDoComputador($event)" class="text-base">
        </label>
        <span x-show="enviandoImagem" class="text-texto-secundario">Enviando…</span>
        <label class="flex items-center gap-2 text-texto-secundario">ou endereço https
            <input type="url" x-model="imagemUrl" placeholder="https://..." class="{{ $campo }} w-64">
        </label>
        <button type="button" class="{{ $botao }}" @click="inserirImagemPorEndereco()">Inserir por endereço</button>
        <p x-show="erroImagem" x-text="erroImagem" class="w-full text-red-700" role="alert"></p>
        <button type="button" class="{{ $botao }} ml-auto" @click="visualizando = true">Visualizar e-mail</button>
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
                <button type="button" class="{{ $botao }}" @click="visualizando = false">Fechar</button>
            </div>
            <div class="rounded-card bg-white p-4 text-base text-[#1f1f1f] [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h2]:text-lg [&_h2]:font-semibold [&_hr]:my-4 [&_img]:max-w-full [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_table]:w-full [&_td]:border [&_td]:p-1 [&_th]:border [&_th]:p-1" x-html="htmlDeExemplo()"></div>
        </div>
    </div>
</div>
