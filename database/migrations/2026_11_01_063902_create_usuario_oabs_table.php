<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Várias OABs por usuário (um advogado pode ter mais de uma inscrição).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_oabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('oab_numero', 20);
            $table->char('oab_uf', 2);
            $table->boolean('principal')->default(false);
            $table->timestamps();
            $table->camposExclusao();
            $table->unique(['usuario_id', 'oab_numero', 'oab_uf']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_oabs');
    }
};
