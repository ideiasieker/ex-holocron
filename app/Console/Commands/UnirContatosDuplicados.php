<?php

namespace App\Console\Commands;

use App\Services\UniaoDeContatos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('astrea:unir-contatos {--simular : Mostra quantos cadastros seriam unidos, sem gravar}')]
#[Description('Une os cadastros de contato com o mesmo nome criados pela importação do Astrea')]
class UnirContatosDuplicados extends Command
{
    public function handle(UniaoDeContatos $uniao): int
    {
        $simular = (bool) $this->option('simular');
        $resultado = $uniao->unirDuplicados($simular);

        $this->info(($simular ? 'Seriam unidos: ' : 'Unidos: ').$resultado['unidos'].' cadastros em '.$resultado['grupos'].' grupos.');

        if (! $simular && $resultado['pastasMantidas'] > 0) {
            $this->warn($resultado['pastasMantidas'].' pasta(s) ficaram no cadastro duplicado (o principal já tinha pasta do mesmo tipo). Conferir.');
        }

        return self::SUCCESS;
    }
}
