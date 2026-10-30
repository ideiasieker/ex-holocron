<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de auditoria no banco remoto (conexão "auditoria"), única para
 * dev e prod. Como os dois ambientes rodam esta migração contra o mesmo
 * banco, ela só cria a tabela se ainda não existir.
 *
 * Registro imutável: sem updated_at nem campos de exclusão.
 */
return new class extends Migration
{
    protected $connection = 'auditoria';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('logs_auditoria')) {
            return;
        }

        Schema::connection($this->connection)->create('logs_auditoria', function (Blueprint $table): void {
            $table->id();
            $table->string('ambiente', 20);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('email_informado')->nullable();
            $table->string('acao', 40);
            $table->string('entidade', 100);
            $table->unsignedBigInteger('entidade_id')->nullable();
            $table->uuid('entidade_codigo_publico')->nullable();
            $table->json('dados_antes')->nullable();
            $table->json('dados_depois')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('criado_em');

            $table->index(['entidade', 'entidade_id']);
            $table->index(['usuario_id', 'criado_em']);
            $table->index(['ambiente', 'criado_em']);
            $table->index('acao');
        });
    }

    /**
     * Sem down: a auditoria não é apagada por migração.
     */
    public function down(): void {}
};
