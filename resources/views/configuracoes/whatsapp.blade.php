<x-layouts.app titulo="WhatsApp Business">
    <div class="grid gap-4 md:grid-cols-3">
        @foreach (['Atendentes' => 'Quem responde pelo número do escritório e em que horário.', 'Tratamentos' => 'Como cada contato é tratado nas mensagens (Sr., Sra., Dr.). Usa a lista de Tratamentos do Sistema.', 'Respostas' => 'Mensagens prontas para cobrança, envio de documentos e avisos de audiência.'] as $titulo => $texto)
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-2 font-semibold text-titulo">{{ $titulo }}</h2>
                <p class="text-base text-texto-secundario">{{ $texto }}</p>
            </section>
        @endforeach
    </div>
    <p class="mt-6 rounded-card bg-superficie p-6 text-base text-texto-secundario shadow-suave">
        O envio manual pelo WhatsApp Web (link wa.me) já funciona onde há telefone. A ligação com a API do WhatsApp Business, com disparos automáticos, entra na Fase 4 (integrações); estas telas ganham os cadastros nessa etapa.
    </p>
</x-layouts.app>
