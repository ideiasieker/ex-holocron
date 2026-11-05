<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O polo deixa de ser da qualificação: é escolhido em cada vínculo do contato com o processo.
     */
    public function up(): void
    {
        Schema::table('qualificacoes', function (Blueprint $table) {
            $table->dropColumn('polo');
        });
    }

    public function down(): void
    {
        Schema::table('qualificacoes', function (Blueprint $table) {
            $table->string('polo', 20)->nullable();
        });
    }
};
