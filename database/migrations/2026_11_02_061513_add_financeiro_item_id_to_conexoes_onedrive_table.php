<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pasta do OneDrive onde ficam os extratos e os lançamentos do financeiro (Configurações › Financeiro).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conexoes_onedrive', function (Blueprint $table) {
            $table->string('financeiro_item_id')->nullable()->after('modelos_caminho');
            $table->string('financeiro_caminho')->nullable()->after('financeiro_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('conexoes_onedrive', function (Blueprint $table) {
            $table->dropColumn(['financeiro_item_id', 'financeiro_caminho']);
        });
    }
};
