/**
 * Máscaras de entrada (especificação 8.7). O servidor guarda só os dígitos.
 */
const digitos = (valor) => String(valor ?? '').replace(/\D/g, '');

const aplicar = (valor, padrao) => {
    let resultado = '';
    let posicao = 0;

    for (const caractere of padrao) {
        if (posicao >= valor.length) {
            break;
        }

        if (caractere === '0') {
            resultado += valor[posicao++];
        } else {
            resultado += caractere;
        }
    }

    return resultado;
};

export const mascaras = {
    cpf: (valor) => aplicar(digitos(valor).slice(0, 11), '000.000.000-00'),
    cnpj: (valor) => aplicar(digitos(valor).slice(0, 14), '00.000.000/0000-00'),
    cep: (valor) => aplicar(digitos(valor).slice(0, 8), '00000-000'),
    telefone: (valor) => {
        const numero = digitos(valor).slice(0, 11);

        return aplicar(numero, numero.length > 10 ? '(00) 00000-0000' : '(00) 0000-0000');
    },
    digitos: (valor, limite) => digitos(valor).slice(0, limite),
};

/**
 * Diretiva x-mascara="cpf": formata enquanto o usuário digita.
 */
export default (Alpine) => {
    Alpine.directive('mascara', (elemento, { expression }) => {
        const formatar = () => {
            const tipo = expression === 'cpf-cnpj' ? (elemento.dataset.tipo === 'pj' ? 'cnpj' : 'cpf') : expression;
            const [nome, limite] = tipo.split(':');
            const formatado = nome === 'digitos' ? mascaras.digitos(elemento.value, Number(limite)) : mascaras[nome](elemento.value);

            if (formatado !== elemento.value) {
                elemento.value = formatado;
            }
        };

        elemento.addEventListener('input', formatar);
        formatar();

        // O tipo (PF ou PJ) pode mudar depois: reaplica a máscara.
        new MutationObserver(formatar).observe(elemento, { attributes: true, attributeFilter: ['data-tipo'] });
    });
};
