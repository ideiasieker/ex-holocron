<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            // Tema padrão do escritório (chave de TemaVisual::TEMAS). Quem não escolheu cores próprias usa este.
            $table->string('tema_padrao', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->dropColumn('tema_padrao');
        });
    }
};
