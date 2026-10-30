<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ficha completa do contato (especificação 8.1, Clientes; divergência 43 da
 * Fase 2): telefones, e-mails e endereços múltiplos, informações
 * complementares e documentação. O e-mail, o telefone e o WhatsApp únicos
 * passam para as tabelas próprias.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contato_telefones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('contatos')->cascadeOnDelete();
            $table->string('numero', 20);
            $table->string('descricao', 40)->nullable();
            $table->boolean('whatsapp')->default(false);
            $table->boolean('principal')->default(false);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('contato_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('contatos')->cascadeOnDelete();
            $table->string('email');
            $table->string('descricao', 40)->nullable();
            $table->boolean('principal')->default(false);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('contato_enderecos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contato_id')->constrained('contatos')->cascadeOnDelete();
            $table->string('cep', 8)->nullable();
            $table->string('logradouro')->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('complemento', 100)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cidade', 100)->nullable();
            $table->string('uf', 2)->nullable();
            $table->string('descricao', 40)->nullable();
            $table->boolean('principal')->default(false);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::table('contatos', function (Blueprint $table) {
            // Documentação.
            $table->string('rg', 20)->nullable();
            $table->string('rg_orgao_emissor', 30)->nullable();
            $table->string('ctps', 30)->nullable();
            $table->string('pis', 11)->nullable();
            $table->string('titulo_eleitor', 12)->nullable();
            $table->string('cnh', 11)->nullable();
            $table->string('passaporte', 20)->nullable();
            $table->string('certificado_reservista', 30)->nullable();

            // Informações complementares.
            $table->date('data_nascimento')->nullable();
            $table->string('profissao', 100)->nullable();
            $table->string('estado_civil', 20)->nullable();
            $table->string('nome_mae')->nullable();
            $table->string('nome_pai')->nullable();
            $table->string('naturalidade', 100)->nullable();
            $table->string('nacionalidade', 60)->nullable();
            $table->string('banco', 100)->nullable();
            $table->string('agencia', 20)->nullable();
            $table->string('conta', 30)->nullable();
            $table->string('tipo_chave_pix', 20)->nullable();
            $table->string('chave_pix', 100)->nullable();
            $table->boolean('falecido')->default(false);
        });

        $this->moverContatosAntigos();

        Schema::table('contatos', function (Blueprint $table) {
            $table->dropColumn(['email', 'telefone', 'whatsapp']);
        });
    }

    public function down(): void
    {
        Schema::table('contatos', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->dropColumn([
                'rg', 'rg_orgao_emissor', 'ctps', 'pis', 'titulo_eleitor', 'cnh', 'passaporte', 'certificado_reservista',
                'data_nascimento', 'profissao', 'estado_civil', 'nome_mae', 'nome_pai', 'naturalidade', 'nacionalidade',
                'banco', 'agencia', 'conta', 'tipo_chave_pix', 'chave_pix', 'falecido',
            ]);
        });

        Schema::dropIfExists('contato_enderecos');
        Schema::dropIfExists('contato_emails');
        Schema::dropIfExists('contato_telefones');
    }

    /**
     * Copia o e-mail, o telefone e o WhatsApp já gravados para as tabelas novas.
     */
    private function moverContatosAntigos(): void
    {
        $agora = now();

        foreach (DB::table('contatos')->get(['id', 'email', 'telefone', 'whatsapp']) as $contato) {
            $telefone = preg_replace('/\D/', '', (string) $contato->telefone);
            $whatsapp = preg_replace('/\D/', '', (string) $contato->whatsapp);

            if ($contato->email !== null && $contato->email !== '') {
                DB::table('contato_emails')->insert([
                    'contato_id' => $contato->id, 'email' => $contato->email, 'principal' => true,
                    'created_at' => $agora, 'updated_at' => $agora,
                ]);
            }

            if ($telefone !== '') {
                DB::table('contato_telefones')->insert([
                    'contato_id' => $contato->id, 'numero' => $telefone, 'whatsapp' => $telefone === $whatsapp, 'principal' => true,
                    'created_at' => $agora, 'updated_at' => $agora,
                ]);
            }

            if ($whatsapp !== '' && $whatsapp !== $telefone) {
                DB::table('contato_telefones')->insert([
                    'contato_id' => $contato->id, 'numero' => $whatsapp, 'whatsapp' => true, 'principal' => $telefone === '',
                    'created_at' => $agora, 'updated_at' => $agora,
                ]);
            }
        }
    }
};
