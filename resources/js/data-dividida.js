/**
 * Data escolhida em três campos (dia, mês e ano). O valor enviado ao servidor
 * é a data no formato AAAA-MM-DD, ou vazio enquanto algum campo não estiver preenchido.
 */
export default (valorInicial) => {
    const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valorInicial ?? '');

    return {
        dia: partes ? String(Number(partes[3])) : '',
        mes: partes ? String(Number(partes[2])) : '',
        ano: partes ? partes[1] : '',

        get valor() {
            if (this.dia === '' || this.mes === '' || this.ano === '') {
                return '';
            }

            return `${this.ano}-${String(this.mes).padStart(2, '0')}-${String(this.dia).padStart(2, '0')}`;
        },
    };
};
