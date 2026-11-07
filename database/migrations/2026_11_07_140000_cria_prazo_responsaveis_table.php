<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prazo com um ou mais responsáveis. A coluna prazos.responsavel_id continua por compatibilidade e sai numa publicação seguinte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prazo_responsaveis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prazo_id')->constrained('prazos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['prazo_id', 'user_id']);
        });

        DB::statement('INSERT INTO prazo_responsaveis (prazo_id, user_id, created_at, updated_at) SELECT id, responsavel_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM prazos WHERE responsavel_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('prazo_responsaveis');
    }
};
