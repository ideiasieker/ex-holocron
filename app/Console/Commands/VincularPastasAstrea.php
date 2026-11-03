<?php

namespace App\Console\Commands;

use App\Services\VinculoPastasAstrea;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('astrea:vincular-pastas {--simular : Mostra o que seria ligado, sem gravar}')]
#[Description('Liga a pasta raiz de cada cliente do Astrea no OneDrive, pelo nome da pasta')]
class VincularPastasAstrea extends Command
{
    public function handle(VinculoPastasAstrea $vinculo): int
    {
        $resultado = $vinculo->vincular((bool) $this->option('simular'));

        if ($resultado === null) {
            $this->error('O OneDrive não está conectado neste ambiente.');

            return self::FAILURE;
        }

        $this->info(($this->option('simular') ? 'Seriam ligados: ' : 'Ligados: ').$resultado['ligados']
            .' · já ligados: '.$resultado['jaLigados']
            .' · sem pasta: '.count($resultado['semPasta'])
            .' · sem cliente de mesmo nome: '.count($resultado['semNomeCorrespondente']));

        if ($resultado['semPasta'] !== []) {
            $this->warn('Sem pasta ou pasta em conflito: '.implode(', ', array_slice(array_unique($resultado['semPasta']), 0, 50)));
        }

        if ($resultado['semNomeCorrespondente'] !== []) {
            $this->warn('Pasta sem cliente de mesmo nome (ligar à mão): '.implode(', ', array_slice(array_unique($resultado['semNomeCorrespondente']), 0, 50)));
        }

        if ($resultado['duplicadas'] !== []) {
            $this->warn('Mais de uma pasta com o mesmo código (conferir antes): '.implode(', ', array_unique($resultado['duplicadas'])));
        }

        return self::SUCCESS;
    }
}
