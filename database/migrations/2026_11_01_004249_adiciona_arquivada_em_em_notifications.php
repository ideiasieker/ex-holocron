<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estado "arquivada" da notificação: sai da caixa de entrada, mas continua na lista de arquivadas.
 * Nulo significa que está na caixa de entrada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->timestamp('arquivada_em')->nullable()->after('read_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['arquivada_em']);
            $table->dropColumn('arquivada_em');
        });
    }
};
