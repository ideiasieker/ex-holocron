<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Listas configuráveis de tipo de telefone, e-mail e endereço do contato (autorizado pelo administrador em 03/11/2026).
 * Cadastro em Configurações › Listas. Entram com valores iniciais, que o escritório pode editar.
 */
return new class extends Migration
{
    private const TABELAS = ['tipos_telefone', 'tipos_email', 'tipos_endereco'];

    public function up(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::create($tabela, function (Blueprint $table) {
                $table->id();
                $table->string('nome', 40);
                $table->string('nome_busca', 40)->unique();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
                $table->camposExclusao();
            });
        }

        $iniciais = [
            'tipos_telefone' => ['Celular', 'Residencial', 'Comercial'],
            'tipos_email' => ['Pessoal', 'Comercial', 'Outro'],
            'tipos_endereco' => ['Comercial', 'Pessoal', 'Outro'],
        ];

        foreach ($iniciais as $tabela => $nomes) {
            foreach ($nomes as $nome) {
                DB::table($tabela)->insert([
                    'nome' => $nome,
                    'nome_busca' => mb_strtolower($nome),
                    'ativo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::dropIfExists($tabela);
        }
    }
};
