import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import TextAlign from '@tiptap/extension-text-align';
import { Table } from '@tiptap/extension-table';
import TableRow from '@tiptap/extension-table-row';
import TableCell from '@tiptap/extension-table-cell';
import TableHeader from '@tiptap/extension-table-header';
import { TextStyle } from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import Placeholder from '@tiptap/extension-placeholder';

/**
 * Editor WYSIWYG dos e-mails: títulos, negrito, itálico, sublinhado, listas, separador, alinhamento,
 * cor, tamanho, tabela, link, imagem (endereço ou arquivo do computador) e visualização.
 * O HTML vai para um campo oculto; o servidor limpa o conteúdo ao salvar.
 */
const TamanhoFonte = TextStyle.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            fontSize: {
                default: null,
                parseHTML: (elemento) => elemento.style.fontSize || null,
                renderHTML: (atributos) => (atributos.fontSize ? { style: `font-size: ${atributos.fontSize}` } : {}),
            },
        };
    },
});

export default (htmlInicial = '', enviarImagemUrl = '', tokenCsrf = '') => ({
    html: htmlInicial,
    editor: null,
    imagemUrl: '',
    linkUrl: '',
    enviandoImagem: false,
    erroImagem: '',
    visualizando: false,
    init() {
        this.editor = new Editor({
            element: this.$refs.area,
            extensions: [
                StarterKit.configure({ heading: { levels: [1, 2, 3] }, link: { openOnClick: false, autolink: true, protocols: ['http', 'https', 'mailto'] } }),
                Image,
                TextAlign.configure({ types: ['heading', 'paragraph'] }),
                Table.configure({ resizable: false }),
                TableRow,
                TableHeader,
                TableCell,
                TextStyle,
                TamanhoFonte,
                Color,
                Placeholder.configure({ placeholder: 'Escreva o texto do e-mail. Use as variáveis para preencher com os dados do envio.' }),
            ],
            content: this.html,
            onUpdate: ({ editor }) => {
                this.html = editor.getHTML();
            },
        });
    },
    destroy() {
        this.editor?.destroy();
    },
    comando(acao) {
        const c = this.editor.chain().focus();
        const comandos = {
            h1: () => c.toggleHeading({ level: 1 }).run(),
            h2: () => c.toggleHeading({ level: 2 }).run(),
            h3: () => c.toggleHeading({ level: 3 }).run(),
            negrito: () => c.toggleBold().run(),
            italico: () => c.toggleItalic().run(),
            sublinhado: () => c.toggleUnderline().run(),
            riscado: () => c.toggleStrike().run(),
            lista: () => c.toggleBulletList().run(),
            numerada: () => c.toggleOrderedList().run(),
            separador: () => c.setHorizontalRule().run(),
            alinharEsquerda: () => c.setTextAlign('left').run(),
            alinharCentro: () => c.setTextAlign('center').run(),
            alinharDireita: () => c.setTextAlign('right').run(),
            justificar: () => c.setTextAlign('justify').run(),
            tabela: () => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
            linhaAbaixo: () => c.addRowAfter().run(),
            colunaDepois: () => c.addColumnAfter().run(),
            apagarTabela: () => c.deleteTable().run(),
            desfazer: () => c.undo().run(),
            refazer: () => c.redo().run(),
        };
        comandos[acao]?.();
    },
    corTexto(cor) {
        const c = this.editor.chain().focus();
        cor ? c.setColor(cor).run() : c.unsetColor().run();
    },
    tamanhoTexto(tamanho) {
        const c = this.editor.chain().focus();
        tamanho ? c.setMark('textStyle', { fontSize: tamanho }).run() : c.setMark('textStyle', { fontSize: null }).run();
    },
    aplicarLink() {
        const url = this.linkUrl.trim();
        const c = this.editor.chain().focus().extendMarkRange('link');
        if (url === '') {
            c.unsetLink().run();
        } else if (/^(https?:\/\/|mailto:)/i.test(url)) {
            c.setLink({ href: url }).run();
        }
        this.linkUrl = '';
    },
    inserirTexto(texto) {
        this.editor.chain().focus().insertContent(texto).run();
    },
    inserirImagemPorEndereco() {
        const url = this.imagemUrl.trim();
        if (url === '' || !/^https:\/\//i.test(url)) {
            this.erroImagem = 'Use um endereço que comece com https://';
            return;
        }
        this.erroImagem = '';
        this.editor.chain().focus().setImage({ src: url }).run();
        this.imagemUrl = '';
    },
    async enviarImagemDoComputador(evento) {
        const arquivo = evento.target.files?.[0];
        evento.target.value = '';
        if (!arquivo) {
            return;
        }
        this.erroImagem = '';
        this.enviandoImagem = true;
        const corpo = new FormData();
        corpo.append('imagem', arquivo);
        try {
            const resposta = await fetch(enviarImagemUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': tokenCsrf, Accept: 'application/json' },
                body: corpo,
            });
            const dados = await resposta.json();
            if (!resposta.ok) {
                this.erroImagem = Object.values(dados.errors ?? {})[0]?.[0] ?? 'Não foi possível enviar a imagem.';
                return;
            }
            this.editor.chain().focus().setImage({ src: dados.url }).run();
        } catch {
            this.erroImagem = 'Não foi possível enviar a imagem. Tente de novo.';
        } finally {
            this.enviandoImagem = false;
        }
    },
    htmlDeExemplo() {
        const exemplos = { '{nome}': 'Nome do cliente', '{tipo}': 'audiência', '{data}': '01/12/2026', '{hora}': '10:00', '{detalhe}': 'Processo 0000000-00.0000.0.00.0000', '{motivo}': 'cliente sem e-mail', '{valor}': 'R$ 0,00', '{vencimento}': '01/12/2026', '{descricao}': 'Honorários' };
        return this.html.replace(/\{(\w+)\}/g, (trecho) => exemplos[trecho] ?? trecho);
    },
});
