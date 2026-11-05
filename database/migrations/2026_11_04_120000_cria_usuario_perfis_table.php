<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Um usuário pode ter mais de um perfil (ex.: Financeiro e Atendimento).
 * users.perfil continua sendo o perfil principal (exibição e listas simples);
 * usuario_perfis guarda o conjunto completo. As permissões somam os perfis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_perfis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('perfil', 40);
            $table->timestamps();

            $table->unique(['user_id', 'perfil']);
        });

        // Quem já existe passa a ter o seu perfil atual como único perfil.
        DB::table('users')->whereNotNull('perfil')->orderBy('id')->chunkById(500, function ($usuarios): void {
            $agora = now();
            DB::table('usuario_perfis')->insert($usuarios->map(fn ($usuario): array => [
                'user_id' => $usuario->id,
                'perfil' => $usuario->perfil,
                'created_at' => $agora,
                'updated_at' => $agora,
            ])->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_perfis');
    }
};
