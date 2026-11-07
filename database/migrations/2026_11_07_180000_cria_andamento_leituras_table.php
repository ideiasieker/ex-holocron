<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Leitura de cada andamento por usuário: uma linha por andamento e usuário que o abriu.
     */
    public function up(): void
    {
        Schema::create('andamento_leituras', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('andamento_id')->constrained('andamentos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('lido_em');
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('excluido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('excluido_em')->nullable();
            $table->text('motivo_exclusao')->nullable();

            $table->unique(['andamento_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('andamento_leituras');
    }
};
