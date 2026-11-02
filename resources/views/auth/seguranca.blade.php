<x-layouts.app titulo="Segurança da conta">
    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-card bg-superficie shadow-suave p-6">
            <h2 class="mb-2 font-semibold">Verificação em duas etapas</h2>

            @if ($usuario->temDoisFatoresAtivo())
                <p class="mb-4 text-base text-texto">
                    Ativa desde {{ $usuario->dois_fatores_confirmado_em->format('d/m/Y') }}.
                    Restam {{ count($usuario->dois_fatores_codigos_recuperacao ?? []) }} códigos de recuperação.
                </p>

                <h3 class="mb-2 text-base font-semibold">Gerar novos códigos de recuperação</h3>
                <p class="mb-4 text-base text-texto">Os códigos atuais deixam de valer. Use se perdeu os códigos ou se já gastou quase todos.</p>

                <form method="POST" action="{{ route('seguranca.codigos') }}">
                    @csrf
                    <x-campo nome="codigo" rotulo="Código do aplicativo autenticador" autocomplete="one-time-code" required />
                    <x-botao>Gerar novos códigos</x-botao>
                </form>
            @elseif (! $usuario->precisaDeDoisFatores())
                <p class="text-base text-texto">O administrador dispensou a verificação em duas etapas para a sua conta.</p>
            @endif
        </section>

        <section class="rounded-card bg-superficie shadow-suave p-6">
            <h2 class="mb-2 font-semibold">Senha</h2>
            <p class="mb-4 text-base text-texto">Para trocar a senha, informe a senha atual e o código do autenticador.</p>
            <a href="{{ route('senha.edit') }}" class="inline-block rounded-pill bg-acento px-4 py-2 text-base font-semibold text-black hover:bg-acento-texto">Alterar senha</a>
        </section>
    </div>
</x-layouts.app>
