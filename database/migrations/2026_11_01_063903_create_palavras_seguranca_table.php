<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Palavras de segurança dos contratos. Cada palavra é usada uma única vez (nunca repete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('palavras_seguranca', function (Blueprint $table) {
            $table->id();
            $table->string('palavra', 60)->unique();
            $table->string('categoria', 40);
            $table->unsignedInteger('lote');
            $table->string('usada_para_tipo', 100)->nullable();
            $table->unsignedBigInteger('usada_para_id')->nullable();
            $table->dateTime('usada_em')->nullable()->index();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('palavras_seguranca');
    }
};
