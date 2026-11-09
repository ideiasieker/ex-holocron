<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Via assinada do contrato ou da procuração, enviada ao sistema e guardada na pasta Contratos (PDF).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->string('documento_assinado_item_id', 64)->nullable()->after('situacao');
            $table->string('documento_assinado_nome', 255)->nullable()->after('documento_assinado_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn(['documento_assinado_item_id', 'documento_assinado_nome']);
        });
    }
};
