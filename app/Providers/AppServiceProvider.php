<?php

namespace App\Providers;

use App\Exceptions\OneDriveNaoConfiguradoException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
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
        $this->registrarMacrosDeMigracao();
        $this->registrarDiscoOneDrive();
        $this->definirRegraDeSenha();
    }

    /**
     * Senha com no mínimo 10 caracteres, letras e números. Em produção,
     * recusa também senhas que já apareceram em vazamentos conhecidos.
     */
    private function definirRegraDeSenha(): void
    {
        Password::defaults(function (): Password {
            $regra = Password::min(10)->letters()->numbers();

            return $this->app->isProduction() ? $regra->uncompromised() : $regra;
        });
    }

    /**
     * Atalhos de migração para as convenções do CLAUDE.md:
     * $table->codigoPublico() e $table->camposExclusao().
     */
    private function registrarMacrosDeMigracao(): void
    {
        Blueprint::macro('codigoPublico', function (): void {
            /** @var Blueprint $this */
            $this->uuid('codigo_publico')->unique();
        });

        Blueprint::macro('camposExclusao', function (): void {
            /** @var Blueprint $this */
            $this->softDeletes();
            $this->foreignId('excluido_por')->nullable()->constrained('users')->nullOnDelete();
            $this->timestamp('excluido_em')->nullable();
            $this->text('motivo_exclusao')->nullable();
        });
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
