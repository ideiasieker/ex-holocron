{{-- Editor WYSIWYG de e-mail (TipTap). Grava HTML no campo $name; o servidor sanitiza ao salvar. --}}
@props(['name', 'value' => '', 'variaveis' => []])
@php $botao = 'rounded-pill px-3 py-1 text-base text-titulo hover:bg-acento-suave'; @endphp
<div x-data="editorEmail(@js((string) $value))" x-init="init()" class="rounded-card bg-areia-clara">
    <div class="flex flex-wrap gap-1 border-b border-borda p-2" role="toolbar" aria-label="Formatação do e-mail">
        <button type="button" class="{{ $botao }}" @click="comando('h1')">Título 1</button>
        <button type="button" class="{{ $botao }}" @click="comando('h2')">Título 2</button>
        <button type="button" class="{{ $botao }}" @click="comando('h3')">Título 3</button>
        <button type="button" class="{{ $botao }} font-bold" @click="comando('negrito')">N</button>
        <button type="button" class="{{ $botao }} italic" @click="comando('italico')">I</button>
        <button type="button" class="{{ $botao }}" @click="comando('lista')">Lista</button>
        <button type="button" class="{{ $botao }}" @click="comando('numerada')">Numerada</button>
        <button type="button" class="{{ $botao }}" @click="comando('separador')">Separador</button>
        <button type="button" class="{{ $botao }}" @click="comando('desfazer')">Desfazer</button>
        <button type="button" class="{{ $botao }}" @click="comando('refazer')">Refazer</button>
    </div>
    <div x-ref="area" class="min-h-48 px-3 py-2 text-base [&_.ProseMirror]:min-h-48 [&_.ProseMirror]:outline-none [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:font-semibold [&_hr]:my-4 [&_hr]:border-borda [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_img]:my-2 [&_img]:max-w-full [&_img]:rounded-card [&_p]:mb-2"></div>
    <input type="hidden" name="{{ $name }}" :value="html">
    <div class="flex flex-wrap items-end gap-2 border-t border-borda p-2 text-base">
        <label class="flex items-center gap-2">
            <span class="text-texto-secundario">Imagem (endereço https)</span>
            <input type="url" x-model="imagemUrl" placeholder="https://..." class="rounded-pill bg-superficie px-3 py-1 outline-none focus:ring-2 focus:ring-acento-texto">
        </label>
        <button type="button" class="{{ $botao }}" @click="inserirImagem()">Inserir imagem</button>
        @if ($variaveis !== [])
            <span class="ml-auto text-texto-secundario">Variáveis:</span>
            @foreach ($variaveis as $variavel => $descricao)
                <button type="button" class="{{ $botao }}" title="{{ $descricao }}" @click="inserirTexto(@js($variavel))"><code>{{ $variavel }}</code></button>
            @endforeach
        @endif
    </div>
</div>
