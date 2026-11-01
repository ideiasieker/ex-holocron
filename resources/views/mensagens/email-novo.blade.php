<x-layouts.app titulo="Novo e-mail">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <div class="mb-4 text-sm">
        <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => 'enviados']) }}" class="rounded-pill px-3 py-1 hover:bg-acento-suave">← E-mails</a>
    </div>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('mensagens.email.enviar') }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Enviar pelo alias</span>
            <select name="alias_id" required class="{{ $campo }}">
                @foreach ($aliases as $alias)
                    <option value="{{ $alias->id }}" @selected(old('alias_id') == $alias->id) @disabled(! $alias->caixa?->ativo)>
                        {{ $alias->endereco }}{{ $alias->nome_exibicao ? ' ('.$alias->nome_exibicao.')' : '' }}{{ $alias->caixa?->ativo ? '' : ' — caixa inativa' }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Para</span>
            <input name="para" required value="{{ old('para') }}" placeholder="Um ou mais endereços, separados por vírgula" class="{{ $campo }}">
        </label>

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Cópia (opcional)</span>
            <input name="copia" value="{{ old('copia') }}" class="{{ $campo }}">
        </label>

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Assunto</span>
            <input name="assunto" required maxlength="255" value="{{ old('assunto') }}" class="{{ $campo }}">
        </label>

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Mensagem</span>
            <textarea name="corpo" required rows="10" maxlength="20000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">{{ old('corpo') }}</textarea>
        </label>

        <label class="block text-sm">
            <span class="mb-1 block font-medium">Vincular a processo (opcional)</span>
            <select name="processo_id" class="{{ $campo }}">
                <option value="">Sem processo</option>
                @foreach ($processos as $processo)
                    <option value="{{ $processo->id }}" @selected(old('processo_id') == $processo->id)>{{ $processo->numeroCnjFormatado() ?? $processo->objeto }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex justify-end">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Enviar</button>
        </div>
    </form>
</x-layouts.app>
