<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convenção de exclusão do projeto (CLAUDE.md): toda tabela tem deleted_at, excluido_por, excluido_em e motivo_exclusao.
     */
    public function up(): void
    {
        Schema::table('contato_responsaveis', function (Blueprint $table): void {
            $table->softDeletes();
            $table->foreignId('excluido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('excluido_em')->nullable();
            $table->text('motivo_exclusao')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contato_responsaveis', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('excluido_por');
            $table->dropSoftDeletes();
            $table->dropColumn(['excluido_em', 'motivo_exclusao']);
        });
    }
};
