<?php

namespace App\Support;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;

/**
 * Valores iniciais da matriz de permissões (D35), aprovados pelo
 * administrador em 30/10/2026. Depois de gravados em permissoes_perfil, o
 * administrador pode mudar pela tela Configurações > Permissões (Fase 3).
 */
class MatrizPermissoes
{
    /**
     * Quem entra em cada módulo restrito.
     *
     * @var array<string, list<Perfil>>
     */
    private const ACESSO_RESTRITO = [
        'financeiro' => [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Financeiro, Perfil::Atendimento],
        'relatorios' => [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Financeiro],
        // Relatórios com valores: Advogado, Cliente, Indicação, Honorários, Impostos (D45).
        'relatorios_financeiros' => [Perfil::Administrador, Perfil::AdvogadoPrincipal],
        'documentos' => [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Advogado, Perfil::Estagiario, Perfil::Financeiro, Perfil::Atendimento],
        'configuracoes' => [Perfil::Administrador],
        'auditoria' => [Perfil::Administrador],
        'backup' => [Perfil::Administrador],
    ];

    public static function padrao(Perfil $perfil, Modulo $modulo, AcaoPermissao $acao): bool
    {
        $entra = ! $modulo->restrito() || in_array($perfil, self::ACESSO_RESTRITO[$modulo->value], true);

        if (! $entra) {
            return false;
        }

        // Registro de auditoria é imutável: só leitura.
        if ($modulo === Modulo::Auditoria) {
            return $acao === AcaoPermissao::Acessar;
        }

        // Nenhum usuário exclui arquivos pelo sistema, só sobrescreve (especificação, OneDrive).
        if ($modulo === Modulo::Documentos && $acao === AcaoPermissao::Excluir) {
            return false;
        }

        if ($acao === AcaoPermissao::Excluir) {
            return in_array($perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true);
        }

        return true;
    }
}
