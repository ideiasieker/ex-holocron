/**
 * Envio de arquivo direto do navegador ao OneDrive (D02: o arquivo não passa
 * pelo servidor). O Holocron abre a sessão; o navegador manda o arquivo em
 * partes de 3,2 MB; no fim, o Holocron registra na auditoria e a página
 * recarrega. Arquivo com o mesmo nome é sobrescrito, depois de confirmar.
 */
const PARTE = 10 * 320 * 1024;

export default (urlSessao, urlConcluido, token, pasta, contexto) => ({
    enviando: false,
    progresso: 0,
    mensagem: '',

    async enviar(evento) {
        const arquivos = Array.from(evento.target.files ?? []);
        evento.target.value = '';

        for (const arquivo of arquivos) {
            if (! await this.enviarUm(arquivo)) {
                return;
            }
        }

        window.location.reload();
    },

    async enviarUm(arquivo) {
        this.mensagem = '';
        this.progresso = 0;

        const resposta = await fetch(urlSessao, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ pasta, nome: arquivo.name, ...contexto }),
        });
        const sessao = await resposta.json();

        if (! resposta.ok) {
            this.mensagem = sessao.erro ?? sessao.message ?? 'Não foi possível enviar.';

            return false;
        }

        if (sessao.sobrescreve && ! window.confirm(`Já existe "${sessao.nome}" nesta pasta. Sobrescrever? A versão atual fica guardada no OneDrive.`)) {
            return true;
        }

        this.enviando = true;

        try {
            for (let inicio = 0; inicio < arquivo.size || inicio === 0; inicio += PARTE) {
                const fim = Math.min(inicio + PARTE, arquivo.size);
                const parte = await fetch(sessao.url, {
                    method: 'PUT',
                    headers: { 'Content-Range': `bytes ${inicio}-${Math.max(fim - 1, 0)}/${arquivo.size}` },
                    body: arquivo.slice(inicio, fim),
                });

                if (! parte.ok && parte.status !== 202) {
                    this.mensagem = `O OneDrive recusou o envio de "${arquivo.name}" (erro ${parte.status}).`;

                    return false;
                }

                this.progresso = arquivo.size ? Math.round((fim / arquivo.size) * 100) : 100;

                if (arquivo.size === 0) {
                    break;
                }
            }
        } finally {
            this.enviando = false;
        }

        await fetch(urlConcluido, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ pasta, nome: sessao.nome, sobrescreveu: sessao.sobrescreve, ...contexto }),
        });

        return true;
    },
});
