<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Modelo inicial: cobrança de honorários em aberto (pedido de 05/11/2026). O escritório pode editar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('modelos_mensagem')->insert([
            'nome' => 'Cobrança de honorários em aberto',
            'nome_busca' => 'cobranca de honorarios em aberto',
            'assunto' => 'Honorários em aberto',
            'corpo' => '<p>Prezado(a) cliente,</p><p>Identificamos honorários em aberto referentes ao seu processo. Pedimos a gentileza de regularizar o pagamento no prazo mais breve.</p><p>Em caso de dúvida, estamos à disposição.</p>',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('modelos_mensagem')->where('nome_busca', 'cobranca de honorarios em aberto')->delete();
    }
};
