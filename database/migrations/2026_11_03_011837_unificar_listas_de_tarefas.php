<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Unifica as listas de tarefas em "Tarefas da Equipe" (decisão do administrador em 03/11/2026).
 * As tarefas de todas as listas passam para a lista única; as demais listas são marcadas como excluídas
 * (soft delete), com o motivo registrado. Nada é apagado de fato.
 */
return new class extends Migration
{
    private const NOME = 'Tarefas da Equipe';

    public function up(): void
    {
        $nomeBusca = Str::lower(Str::ascii(self::NOME));
        $agora = now();

        $unicaId = DB::table('listas_tarefas')->where('nome_busca', $nomeBusca)->value('id');

        if ($unicaId === null) {
            $unicaId = DB::table('listas_tarefas')->insertGetId([
                'nome' => self::NOME,
                'nome_busca' => $nomeBusca,
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        } else {
            DB::table('listas_tarefas')->where('id', $unicaId)->update(['deleted_at' => null, 'ativo' => true]);
        }

        DB::table('tarefas')->where('lista_id', '!=', $unicaId)->orWhereNull('lista_id')->update(['lista_id' => $unicaId]);

        DB::table('listas_tarefas')
            ->where('id', '!=', $unicaId)
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => $agora,
                'motivo_exclusao' => 'Unificada em '.self::NOME,
                'updated_at' => $agora,
            ]);
    }

    public function down(): void
    {
        // Não reversível: as listas antigas foram unificadas.
    }
};
