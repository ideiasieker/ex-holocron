<?php

namespace Tests\Feature;

use App\Exceptions\OneDriveNaoConfiguradoException;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class OneDriveDiscoTest extends TestCase
{
    public function test_disco_sem_credenciais_falha_listando_as_variaveis_ausentes(): void
    {
        config([
            'filesystems.disks.onedrive.tenant_id' => 'tenant',
            'filesystems.disks.onedrive.client_id' => null,
            'filesystems.disks.onedrive.client_secret' => '',
            'filesystems.disks.onedrive.drive_id' => 'drive',
        ]);

        $this->expectException(OneDriveNaoConfiguradoException::class);
        $this->expectExceptionMessage('ONEDRIVE_CLIENT_ID, ONEDRIVE_CLIENT_SECRET');

        Storage::disk('onedrive');
    }

    public function test_disco_com_credenciais_avisa_que_o_adaptador_entra_na_fase_4(): void
    {
        config([
            'filesystems.disks.onedrive.tenant_id' => 'tenant',
            'filesystems.disks.onedrive.client_id' => 'cliente',
            'filesystems.disks.onedrive.client_secret' => 'segredo',
            'filesystems.disks.onedrive.drive_id' => 'drive',
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Fase 4');

        Storage::disk('onedrive');
    }
}
