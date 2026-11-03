<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Evento de atendimento guarda o contato, para que um compromisso não realizado fique visível
     * com quem entrar em contato. Cancelar exige motivo.
     */
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table): void {
            $table->foreignId('contato_id')->nullable()->after('atendimento_id')->constrained('contatos')->nullOnDelete();
            $table->string('motivo_cancelamento', 500)->nullable()->after('situacao');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('contato_id');
            $table->dropColumn('motivo_cancelamento');
        });
    }
};
