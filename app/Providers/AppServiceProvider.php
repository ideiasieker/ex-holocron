<?php

namespace App\Providers;

use App\Exceptions\OneDriveNaoConfiguradoException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registrarDiscoOneDrive();
    }

    /**
     * Registra o driver "onedrive". Falha de forma explícita se faltarem
     * credenciais; o upload real pelo Microsoft Graph entra na Fase 4.
     */
    private function registrarDiscoOneDrive(): void
    {
        Storage::extend('onedrive', function ($app, array $config): never {
            $obrigatorias = [
                'tenant_id' => 'ONEDRIVE_TENANT_ID',
                'client_id' => 'ONEDRIVE_CLIENT_ID',
                'client_secret' => 'ONEDRIVE_CLIENT_SECRET',
                'drive_id' => 'ONEDRIVE_DRIVE_ID',
            ];

            $ausentes = array_values(array_filter(
                $obrigatorias,
                fn (string $variavel, string $chave): bool => blank($config[$chave] ?? null),
                ARRAY_FILTER_USE_BOTH,
            ));

            if ($ausentes !== []) {
                throw OneDriveNaoConfiguradoException::credenciaisAusentes($ausentes);
            }

            throw new LogicException('Disco OneDrive configurado, mas o adaptador do Microsoft Graph só entra na Fase 4.');
        });
    }
}
