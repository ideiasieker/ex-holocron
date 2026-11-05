<x-layouts.app titulo="Permissões">
    <p class="mb-4 max-w-3xl text-base text-texto-secundario">Quem entra em cada módulo e o que pode fazer (D35). O terceiro eixo, o registro (processo restrito, por exemplo), segue a regra de cada cadastro. O administrador sempre mantém Configurações.</p>

    <form method="POST" action="{{ route('configuracoes.permissoes.salvar') }}">
        @csrf
        <div class="overflow-x-auto rounded-card bg-superficie p-4 shadow-suave">
            <table class="lista-cartoes w-full text-base">
                <thead>
                    <tr class="text-left text-base text-texto-secundario">
                        <th class="p-2">Módulo</th>
                        @foreach (\App\Enums\Perfil::cases() as $perfil)
                            <th class="p-2 text-center">{{ $perfil->rotulo() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (\App\Enums\Modulo::cases() as $modulo)
                        <tr class="hover:bg-areia-clara">
                            <td class="p-2 font-medium">{{ $modulo->rotulo() }}</td>
                            @foreach (\App\Enums\Perfil::cases() as $perfil)
                                <td class="p-2">
                                    <div class="flex justify-center gap-2">
                                        @foreach (\App\Enums\AcaoPermissao::cases() as $acao)
                                            <label class="flex flex-col items-center text-base text-texto-secundario" title="{{ $acao->rotulo() }}">
                                                <input type="checkbox" name="permitido[{{ $perfil->value }}][{{ $modulo->value }}][{{ $acao->value }}]" value="1" @checked($matriz[$perfil->value][$modulo->value][$acao->value]) class="accent-acento-forte">
                                                {{ mb_substr($acao->rotulo(), 0, 3) }}
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button data-personalizavel="configuracoes.permissoes.botao_salvar_permissoes" type="submit" class="mt-4 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar permissões</button>
    </form>
</x-layouts.app>
