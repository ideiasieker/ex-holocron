<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto do usuário, exibida no lugar do avatar com a inicial. O arquivo fica no
 * disco privado (storage/app/private) e é servido por rota autenticada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_caminho')->nullable()->after('contato_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('foto_caminho');
        });
    }
};
