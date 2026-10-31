{{-- Aprovar ou recusar o pedido de remarcação (D-85a). Recebe $solicitacao. --}}
<form method="POST" action="{{ route('remarcacoes.decidir', $solicitacao) }}" class="mt-3 flex flex-wrap items-end gap-2">
    @csrf
    <input name="observacao" maxlength="1000" placeholder="Observação (opcional)" aria-label="Observação" class="min-w-64 flex-1 rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">
    <button type="submit" name="decisao" value="aprovar" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Aprovar</button>
    <button type="submit" name="decisao" value="recusar" class="rounded-pill px-4 py-2 text-sm text-red-700 hover:bg-red-50">Recusar</button>
</form>
