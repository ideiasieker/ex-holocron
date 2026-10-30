<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas de suporte da 0.1 (tarefa E7; contexto v0.2, seção 6; D26 a D28;
 * núcleo D-31, D-32, D-66, D-67).
 *
 * - solicitacoes_exclusao: exclusão definitiva só com aprovação do administrador.
 * - registros_acesso: quem abriu registro sigiloso ou privado, e quando.
 * - caixas_email, enderecos_email, caixa_usuario, emails_sincronizados: e-mail
 *   por alias; cada usuário vê só os próprios, o administrador vê todos com auditoria.
 * - mensagens_internas e mensagem_destinatario: mensagens entre usuários,
 *   vinculáveis a processo (D27).
 * - processos_monitorados, processo_importante e integracoes_coleta: coleta de
 *   andamentos e publicações, e a marcação individual de processo importante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitacoes_exclusao', function (Blueprint $table) {
            $table->id();
            $table->morphs('referencia');
            $table->json('dados_registro');
            $table->text('motivo');
            $table->foreignId('solicitante_id')->constrained('users')->restrictOnDelete();
            $table->string('situacao', 20)->default('pendente')->index();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decidido_em')->nullable();
            $table->text('observacao_decisao')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('registros_acesso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->morphs('referencia');
            $table->string('motivo', 40);
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->dateTime('acessado_em')->index();
        });

        Schema::create('caixas_email', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('endereco')->unique();
            $table->string('imap_servidor')->nullable();
            $table->unsignedSmallInteger('imap_porta')->nullable();
            $table->string('smtp_servidor')->nullable();
            $table->unsignedSmallInteger('smtp_porta')->nullable();
            $table->string('seguranca', 10)->default('ssl');
            $table->string('login')->nullable();
            $table->text('senha')->nullable();
            $table->boolean('ativo')->default(true);
            $table->dateTime('sincronizado_em')->nullable();
            $table->text('ultimo_erro')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Aliases: cada endereço pertence a um usuário (núcleo D-32).
        Schema::create('enderecos_email', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caixa_id')->constrained('caixas_email')->restrictOnDelete();
            $table->string('endereco')->unique();
            $table->string('nome_exibicao')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('principal')->default(false);
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('caixa_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caixa_id')->constrained('caixas_email')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['caixa_id', 'usuario_id']);
        });

        Schema::create('emails_sincronizados', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->foreignId('caixa_id')->constrained('caixas_email')->restrictOnDelete();
            $table->foreignId('endereco_id')->nullable()->constrained('enderecos_email')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('direcao', 20);
            $table->string('message_id', 500);
            $table->string('in_reply_to', 500)->nullable();
            $table->string('conversa', 64)->index();
            $table->string('assunto')->nullable();
            $table->string('assunto_busca')->nullable()->index();
            $table->string('remetente');
            $table->json('destinatarios');
            $table->json('copias')->nullable();
            $table->longText('corpo_texto')->nullable();
            $table->longText('corpo_html')->nullable();
            $table->json('anexos')->nullable();
            $table->dateTime('data_email')->index();
            $table->dateTime('lido_em')->nullable();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->nullOnDelete();
            // Sugestão por número CNJ: nunca aplicada sem confirmação (D27).
            $table->foreignId('processo_sugerido_id')->nullable()->constrained('processos')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();

            $table->unique(['caixa_id', 'message_id']);
        });

        Schema::create('mensagens_internas', function (Blueprint $table) {
            $table->id();
            $table->codigoPublico();
            $table->foreignId('remetente_id')->constrained('users')->restrictOnDelete();
            $table->string('assunto')->nullable();
            $table->text('corpo');
            $table->foreignId('resposta_a_id')->nullable()->constrained('mensagens_internas')->nullOnDelete();
            $table->foreignId('processo_id')->nullable()->constrained('processos')->nullOnDelete();
            $table->timestamps();
            $table->camposExclusao();
        });

        Schema::create('mensagem_destinatario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mensagem_id')->constrained('mensagens_internas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('lida_em')->nullable();
            $table->timestamps();

            $table->unique(['mensagem_id', 'usuario_id']);
        });

        Schema::create('processos_monitorados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->unique()->constrained('processos')->cascadeOnDelete();
            $table->string('fonte', 20);
            $table->boolean('ativo')->default(true);
            $table->dateTime('ultima_consulta_em')->nullable();
            $table->dateTime('proxima_consulta_em')->nullable()->index();
            $table->unsignedSmallInteger('falhas_seguidas')->default(0);
            $table->text('ultimo_erro')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });

        // Marcação individual de processo importante (núcleo D-31).
        Schema::create('processo_importante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['processo_id', 'usuario_id']);
        });

        // Configuração dos coletores (DJEN/Comunica, DataJud etc.). Credenciais ficam no .env.
        Schema::create('integracoes_coleta', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('fonte', 20);
            $table->json('parametros')->nullable();
            $table->boolean('ativo')->default(true);
            $table->dateTime('ultima_execucao_em')->nullable();
            $table->json('ultimo_resultado')->nullable();
            $table->text('ultimo_erro')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integracoes_coleta');
        Schema::dropIfExists('processo_importante');
        Schema::dropIfExists('processos_monitorados');
        Schema::dropIfExists('mensagem_destinatario');
        Schema::dropIfExists('mensagens_internas');
        Schema::dropIfExists('emails_sincronizados');
        Schema::dropIfExists('caixa_usuario');
        Schema::dropIfExists('enderecos_email');
        Schema::dropIfExists('caixas_email');
        Schema::dropIfExists('registros_acesso');
        Schema::dropIfExists('solicitacoes_exclusao');
    }
};
