<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assinatura da Agenda no Google Agenda (decisão do administrador em
 * 31/10/2026): cada usuário tem um endereço secreto. Só o hash da chave fica
 * no banco; a chave aparece uma vez, ao gerar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('agenda_chave_hash', 64)->nullable()->unique()->after('oab_uf');
            $table->dateTime('agenda_chave_gerada_em')->nullable()->after('agenda_chave_hash');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['agenda_chave_hash']);
            $table->dropColumn(['agenda_chave_hash', 'agenda_chave_gerada_em']);
        });
    }
};
