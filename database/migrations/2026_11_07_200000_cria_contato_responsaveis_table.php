<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Responsáveis do contato no escritório, em lista (etapa 23). contatos.responsavel_id continua
     * com o primeiro da lista, por compatibilidade. Quem já tinha responsável entra na lista.
     */
    public function up(): void
    {
        Schema::create('contato_responsaveis', function (Blueprint $tabela): void {
            $tabela->id();
            $tabela->foreignId('contato_id')->constrained('contatos')->cascadeOnDelete();
            $tabela->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $tabela->timestamps();

            $tabela->unique(['contato_id', 'user_id']);
        });

        DB::table('contatos')
            ->whereNotNull('responsavel_id')
            ->orderBy('id')
            ->each(function ($contato): void {
                DB::table('contato_responsaveis')->insertOrIgnore([
                    'contato_id' => $contato->id,
                    'user_id' => $contato->responsavel_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('contato_responsaveis');
    }
};
