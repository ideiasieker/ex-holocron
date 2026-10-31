<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OneDrive pelo Microsoft Graph (D02; especificação 8.2 e 8.3; decisão do
 * administrador em 31/10/2026, que antecipa esta parte da Fase 4):
 *
 * - conexoes_onedrive: a conta do escritório, com a pasta raiz escolhida. Os
 *   tokens ficam criptografados. Os vínculos usam o id do item no OneDrive,
 *   não o caminho: trocar a raiz ou renomear pasta não perde o vínculo.
 * - pastas_onedrive: a pasta de cada cliente e processo (e as subpastas
 *   Documentos e Financeiro).
 * - areas.pasta_prefixo e pasta_nome: a pasta da área dentro de PROCESSOS
 *   (ex.: "CR" e "CR - CRIMINAL").
 * - sequencias_pasta: o próximo número por prefixo, sem duplicar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conexoes_onedrive', function (Blueprint $table) {
            $table->id();
            $table->string('conta_email')->nullable();
            $table->string('conta_nome')->nullable();
            $table->string('drive_id')->nullable();
            $table->string('raiz_item_id')->nullable();
            $table->string('raiz_caminho')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->dateTime('expira_em')->nullable();
            $table->foreignId('conectado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('conectado_em')->nullable();
            $table->text('ultimo_erro')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('pastas_onedrive', function (Blueprint $table) {
            $table->id();
            $table->morphs('referencia');
            $table->string('tipo', 20);
            $table->string('drive_id');
            $table->string('item_id');
            $table->string('nome');
            $table->string('web_url', 1000)->nullable();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();

            $table->index(['referencia_type', 'referencia_id', 'tipo']);
            $table->index('item_id');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->string('pasta_prefixo', 10)->nullable()->after('nome');
            $table->string('pasta_nome')->nullable()->after('pasta_prefixo');
        });

        Schema::create('sequencias_pasta', function (Blueprint $table) {
            $table->id();
            $table->string('prefixo', 10)->unique();
            $table->unsignedInteger('ultimo')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequencias_pasta');

        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn(['pasta_prefixo', 'pasta_nome']);
        });

        Schema::dropIfExists('pastas_onedrive');
        Schema::dropIfExists('conexoes_onedrive');
    }
};
