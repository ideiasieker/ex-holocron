<x-layouts.provisorio titulo="Início">
    <div class="rounded-[14px] bg-white p-8">
        <p class="text-lg font-semibold">Olá, {{ auth()->user()->name }}.</p>
        <p class="mt-2 text-sm text-neutral-600">Você entrou no Holocron. O painel completo chega nas próximas etapas.</p>
    </div>
</x-layouts.provisorio>
