/**
 * Formulário do contato (especificação 8.1): abas, listas de telefones,
 * e-mails e endereços, e busca de endereço pelo CEP. O envio recarrega a
 * página, como as demais ações.
 */
const linhaVazia = {
    telefones: () => ({ id: null, tipo_telefone_id: null, numero: '', descricao: '', whatsapp: false, principal: false }),
    emails: () => ({ id: null, tipo_email_id: null, email: '', descricao: '', principal: false }),
    enderecos: () => ({ id: null, tipo_endereco_id: null, cep: '', logradouro: '', numero: '', complemento: '', bairro: '', cidade: '', uf: '', descricao: '', principal: false }),
};

export default (inicial) => ({
    aba: inicial.aba ?? 'pessoais',
    tipo: inicial.tipo,
    falecido: inicial.falecido,
    telefones: inicial.telefones.length ? inicial.telefones : [linhaVazia.telefones()],
    emails: inicial.emails.length ? inicial.emails : [linhaVazia.emails()],
    enderecos: inicial.enderecos.length ? inicial.enderecos : [linhaVazia.enderecos()],
    buscandoCep: null,
    erroCep: {},

    get pessoaFisica() {
        return this.tipo === 'pf';
    },

    incluir(lista) {
        this[lista].push(linhaVazia[lista]());
    },

    remover(lista, indice) {
        this[lista].splice(indice, 1);

        if (this[lista].length === 0) {
            this.incluir(lista);
        }
    },

    marcarPrincipal(lista, indice) {
        this[lista].forEach((linha, posicao) => {
            linha.principal = posicao === indice;
        });
    },

    async buscarCep(indice) {
        const endereco = this.enderecos[indice];
        const cep = String(endereco.cep).replace(/\D/g, '');
        this.erroCep[indice] = null;

        if (cep.length !== 8) {
            return;
        }

        this.buscandoCep = indice;

        try {
            const resposta = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
            const dados = await resposta.json();

            if (dados.erro) {
                this.erroCep[indice] = 'CEP não encontrado. Preencha o endereço à mão.';

                return;
            }

            endereco.logradouro = dados.logradouro || endereco.logradouro;
            endereco.bairro = dados.bairro || endereco.bairro;
            endereco.cidade = dados.localidade || endereco.cidade;
            endereco.uf = dados.uf || endereco.uf;
        } catch {
            this.erroCep[indice] = 'Não foi possível buscar o CEP agora. Preencha o endereço à mão.';
        } finally {
            this.buscandoCep = null;
        }
    },
});
