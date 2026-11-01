<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conexão do escritório com a conta Google (Drive para backups e Meet/Agenda). Uma conta só.
 * Os tokens ficam criptografados no banco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conexoes_google', function (Blueprint $table) {
            $table->id();
            $table->string('conta_email', 255)->nullable();
            $table->text('refresh_token')->nullable();
            $table->text('access_token')->nullable();
            $table->dateTime('expira_em')->nullable();
            $table->string('pasta_backup_id', 255)->nullable();
            $table->string('pasta_backup_nome', 255)->nullable();
            $table->foreignId('conectado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conexoes_google');
    }
};
