import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';

/**
 * Editor WYSIWYG dos e-mails: cabeçalhos, negrito, itálico, listas, separador e imagem (por endereço).
 * O HTML vai para um campo oculto, que o servidor sanitiza antes de gravar.
 */
export default (htmlInicial = '') => ({
    html: htmlInicial,
    editor: null,
    imagemUrl: '',
    init() {
        this.editor = new Editor({
            element: this.$refs.area,
            extensions: [StarterKit.configure({ heading: { levels: [1, 2, 3] } }), Image],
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
        const cadeia = this.editor.chain().focus();
        const comandos = {
            h1: () => cadeia.toggleHeading({ level: 1 }).run(),
            h2: () => cadeia.toggleHeading({ level: 2 }).run(),
            h3: () => cadeia.toggleHeading({ level: 3 }).run(),
            negrito: () => cadeia.toggleBold().run(),
            italico: () => cadeia.toggleItalic().run(),
            lista: () => cadeia.toggleBulletList().run(),
            numerada: () => cadeia.toggleOrderedList().run(),
            separador: () => cadeia.setHorizontalRule().run(),
            desfazer: () => cadeia.undo().run(),
            refazer: () => cadeia.redo().run(),
        };
        comandos[acao]?.();
    },
    inserirTexto(texto) {
        this.editor.chain().focus().insertContent(texto).run();
    },
    inserirImagem() {
        const url = this.imagemUrl.trim();
        if (url === '' || ! /^https:\/\//i.test(url)) {
            return;
        }
        this.editor.chain().focus().setImage({ src: url }).run();
        this.imagemUrl = '';
    },
});
