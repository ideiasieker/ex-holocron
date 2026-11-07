/**
 * Authenticator na topbar (D63): gera o código da conta escolhida e mostra a contagem até expirar.
 * Enquanto o painel estiver aberto, gera o próximo código quando o atual expira.
 */
export default function cofreTotp(urlBase, tokenCsrf) {
    return {
        aberto: false,
        carregando: null,
        codigos: {},
        copiado: null,
        erro: null,
        agora: Date.now(),
        relogio: null,

        init() {
            this.relogio = setInterval(() => {
                this.agora = Date.now();

                if (!this.aberto || this.carregando || this.erro) {
                    return;
                }

                const vencido = Object.keys(this.codigos).find((identificador) => this.restante(identificador) === 0);

                if (vencido) {
                    this.gerar(vencido);
                }
            }, 1000);
        },

        async copiar(identificador) {
            const registro = this.codigos[identificador];

            if (!registro) {
                return;
            }

            await navigator.clipboard.writeText(registro.codigo.replace(/\s/g, ''));
            this.copiado = identificador;

            // Registra a cópia na auditoria (sem o código). Falha de rede não impede a cópia.
            fetch(`${urlBase}/${identificador}/copia`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tokenCsrf, 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            }).catch(() => {});

            setTimeout(() => {
                if (this.copiado === identificador) {
                    this.copiado = null;
                }
            }, 1500);
        },

        destroy() {
            clearInterval(this.relogio);
        },

        abrir() {
            this.aberto = !this.aberto;
            this.erro = null;
        },

        fechar() {
            this.aberto = false;
        },

        restante(identificador) {
            const registro = this.codigos[identificador];

            if (!registro) {
                return 0;
            }

            return Math.max(0, Math.ceil((registro.expiraEm - this.agora) / 1000));
        },

        async gerar(identificador) {
            this.carregando = identificador;
            this.erro = null;

            try {
                const resposta = await fetch(`${urlBase}/${identificador}/codigo`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': tokenCsrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!resposta.ok) {
                    throw new Error('Não foi possível gerar o código.');
                }

                const dados = await resposta.json();
                this.agora = Date.now();
                this.codigos = {
                    ...this.codigos,
                    [identificador]: { codigo: dados.codigo, expiraEm: Date.now() + dados.segundos_restantes * 1000 },
                };
            } catch (erro) {
                this.erro = erro.message;
            } finally {
                this.carregando = null;
            }
        },
    };
}
