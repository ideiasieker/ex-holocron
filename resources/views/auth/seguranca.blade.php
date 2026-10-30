<x-layouts.provisorio titulo="Segurança da conta">
    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-[14px] bg-white p-6">
            <h2 class="mb-2 font-semibold">Verificação em duas etapas</h2>

            @if ($usuario->temDoisFatoresAtivo())
                <p class="mb-4 text-sm text-neutral-600">
                    Ativa desde {{ $usuario->dois_fatores_confirmado_em->format('d/m/Y') }}.
                    Restam {{ count($usuario->dois_fatores_codigos_recuperacao ?? []) }} códigos de recuperação.
                </p>

                <h3 class="mb-2 text-sm font-semibold">Gerar novos códigos de recuperação</h3>
                <p class="mb-4 text-sm text-neutral-600">Os códigos atuais deixam de valer. Use se perdeu os códigos ou se já gastou quase todos.</p>

                <form method="POST" action="{{ route('seguranca.codigos') }}">
                    @csrf
                    <x-campo nome="codigo" rotulo="Código do aplicativo autenticador" autocomplete="one-time-code" required />
                    <x-botao>Gerar novos códigos</x-botao>
                </form>
            @elseif (! $usuario->precisaDeDoisFatores())
                <p class="text-sm text-neutral-600">O administrador dispensou a verificação em duas etapas para a sua conta.</p>
            @endif
        </section>

        <section class="rounded-[14px] bg-white p-6">
            <h2 class="mb-2 font-semibold">Senha</h2>
            <p class="mb-4 text-sm text-neutral-600">Para trocar a senha, informe a senha atual e o código do autenticador.</p>
            <a href="{{ route('senha.edit') }}" class="inline-block rounded-[9px] bg-[#A8A254] px-4 py-2 text-sm font-semibold text-black hover:bg-[#8A8444]">Alterar senha</a>
        </section>
    </div>
</x-layouts.provisorio>
