<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Um contato pode estar em mais de uma empresa. A tabela contato_empresa guarda
 * essas ligações, com a empresa principal marcada. A coluna pessoa_juridica_id
 * continua existindo e fica igual à empresa principal, para o código antigo seguir
 * funcionando; ela sai numa publicação seguinte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contato_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('contatos')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('contatos')->cascadeOnDelete();
            $table->boolean('principal')->default(false);
            $table->timestamps();

            $table->unique(['contato_id', 'empresa_id']);
        });

        // Copia a ligação atual como empresa principal.
        DB::statement(<<<'SQL'
            INSERT INTO contato_empresa (contato_id, empresa_id, principal, created_at, updated_at)
            SELECT id, pessoa_juridica_id, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            FROM contatos
            WHERE pessoa_juridica_id IS NOT NULL
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('contato_empresa');
    }
};
