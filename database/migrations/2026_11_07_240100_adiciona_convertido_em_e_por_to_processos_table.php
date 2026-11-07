<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data e usuário que converteram o atendimento em processo (D40).
     */
    public function up(): void
    {
        Schema::table('processos', function (Blueprint $table): void {
            $table->timestamp('convertido_em')->nullable()->after('atendimento_id');
            $table->foreignId('convertido_por')->nullable()->after('convertido_em')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('processos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('convertido_por');
            $table->dropColumn('convertido_em');
        });
    }
};
