<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Etapa do processo (Fazer, Em andamento, Concluído) e motivo de conclusão.
     * A área passa a ser opcional, porque processos importados podem não tê-la. O formulário continua exigindo área em novos cadastros.
     */
    public function up(): void
    {
        Schema::table('processos', function (Blueprint $table): void {
            $table->string('etapa', 20)->default('fazer')->after('situacao')->index();
            $table->string('motivo_conclusao', 255)->nullable()->after('etapa');
        });

        Schema::table('processos', function (Blueprint $table): void {
            $table->unsignedBigInteger('area_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('processos', function (Blueprint $table): void {
            $table->dropIndex(['etapa']);
            $table->dropColumn(['etapa', 'motivo_conclusao']);
        });
    }
};
