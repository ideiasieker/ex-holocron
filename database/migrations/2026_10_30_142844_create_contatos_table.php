<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cadastro único de pessoas e empresas (D37; núcleo D-02, D-90 a D-100).
 * Cliente é o perfil do contato, não uma tabela separada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contatos', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->string('tipo_pessoa', 2);
            $table->string('perfil', 20)->default('contato')->index();
            $table->string('nome');
            $table->string('nome_busca')->index();
            $table->string('nome_fantasia')->nullable();
            $table->string('nome_fantasia_busca')->nullable()->index();
            $table->string('cpf_cnpj', 14)->nullable()->unique();
            $table->string('tratamento', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('origem', 20)->nullable();
            $table->foreignId('indicado_por_id')->nullable()->constrained('contatos')->nullOnDelete();
            $table->foreignId('responsavel_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pessoa_juridica_id')->nullable()->constrained('contatos')->nullOnDelete();
            $table->string('codigo_pasta', 30)->nullable()->index();
            $table->string('atividade_economica')->nullable();
            $table->date('data_obito')->nullable();
            $table->foreignId('responsavel_espolio_id')->nullable()->constrained('contatos')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contatos');
    }
};
