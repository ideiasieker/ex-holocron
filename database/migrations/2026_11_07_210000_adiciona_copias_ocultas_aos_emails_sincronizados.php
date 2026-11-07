<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cópia oculta (Cco) dos e-mails enviados: quem recebeu em Cco fica registrado só para o remetente (etapa 13).
     */
    public function up(): void
    {
        Schema::table('emails_sincronizados', function (Blueprint $tabela): void {
            $tabela->json('copias_ocultas')->nullable()->after('copias');
        });
    }

    public function down(): void
    {
        Schema::table('emails_sincronizados', function (Blueprint $tabela): void {
            $tabela->dropColumn('copias_ocultas');
        });
    }
};
