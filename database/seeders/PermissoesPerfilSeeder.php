<?php

namespace Database\Seeders;

use App\Enums\AcaoAuditoria;
use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\PermissaoPerfil;
use App\Services\Auditoria;
use App\Support\MatrizPermissoes;
use Illuminate\Database\Seeder;

/**
 * Grava a matriz inicial de permissões (D35). Idempotente: só cria as
 * combinações que faltam e nunca muda o que o administrador já alterou.
 * Registra um único evento na auditoria, com o total de linhas criadas.
 */
class PermissoesPerfilSeeder extends Seeder
{
    public function run(Auditoria $auditoria): void
    {
        $agora = now();
        $linhas = [];

        foreach (Perfil::cases() as $perfil) {
            foreach (Modulo::cases() as $modulo) {
                foreach (AcaoPermissao::cases() as $acao) {
                    $linhas[] = [
                        'perfil' => $perfil->value,
                        'modulo' => $modulo->value,
                        'acao' => $acao->value,
                        'permitido' => MatrizPermissoes::padrao($perfil, $modulo, $acao),
                        'created_at' => $agora,
                        'updated_at' => $agora,
                    ];
                }
            }
        }

        $criadas = 0;

        foreach (array_chunk($linhas, 200) as $bloco) {
            $criadas += PermissaoPerfil::query()->insertOrIgnore($bloco);
        }

        if ($criadas > 0) {
            $auditoria->registrar(
                acao: AcaoAuditoria::Criar,
                entidade: 'permissoes_perfil',
                dadosDepois: ['linhas_criadas' => $criadas, 'origem' => 'matriz inicial (D35)'],
            );
        }

        $this->command?->info("Permissões: {$criadas} combinações criadas, ".(count($linhas) - $criadas).' já existiam.');
    }
}
