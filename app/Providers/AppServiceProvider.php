<?php

namespace App\Providers;

use App\Enums\AcaoAuditoria;
use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Exceptions\OneDriveNaoConfiguradoException;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\EmailSincronizado;
use App\Models\Evento;
use App\Models\Lancamento;
use App\Models\MensagemInterna;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\Email\EmailTransacional;
use App\Services\Permissoes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;
use Symfony\Component\Mime\Email;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Uma instância por requisição: a matriz de permissões é lida uma vez.
        $this->app->scoped(Permissoes::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Atrás do Traefik e da Cloudflare, o pedido pode chegar sem o cabeçalho de protocolo confiável.
        // Se o APP_URL é https, os links gerados também são https (evita conteúdo misto na topbar e nos formulários).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $this->registrarMacrosDeMigracao();
        $this->registrarEnviosDeEmail();
        $this->registrarDiscoOneDrive();
        $this->definirRegraDeSenha();
        $this->definirPermissoes();
        $this->registrarMapaPolimorfico();
    }

    /**
     * Permissões em três eixos (D35). Cada módulo e ação vira uma habilidade
     * "modulo.acao", por exemplo "financeiro.acessar" ou "processos.excluir",
     * usada em rotas (can:financeiro.acessar) e telas (@can).
     */
    private function definirPermissoes(): void
    {
        // Administrador ativo tem todas as permissões, inclusive as habilidades definidas abaixo.
        // A auditoria não pode ser alterada nem excluída por ninguém.
        Gate::before(fn (User $usuario, string $habilidade): ?bool => $usuario->ativo
            && $usuario->perfil === Perfil::Administrador
            && ! in_array($habilidade, ['auditoria.editar', 'auditoria.excluir'], true) ? true : null);

        foreach (Modulo::cases() as $modulo) {
            foreach (AcaoPermissao::cases() as $acao) {
                Gate::define(
                    $modulo->value.'.'.$acao->value,
                    fn (User $usuario): bool => $this->app->make(Permissoes::class)->pode($usuario, $modulo, $acao),
                );
            }
        }

        Gate::define(
            'ver-registro',
            fn (User $usuario, Model $registro): bool => $this->app->make(Permissoes::class)->podeVerRegistro($usuario, $registro),
        );

        // Cadastro de usuários e 2FA de terceiros ficam em Configurações (D33).
        Gate::define(
            'administrar-usuarios',
            fn (User $usuario): bool => $this->app->make(Permissoes::class)->pode($usuario, Modulo::Configuracoes, AcaoPermissao::Editar),
        );

        // Cadastrar contas TOTP e compartilhar acesso: só o administrador (D63).
        Gate::define(
            'administrar-cofre-totp',
            fn (User $usuario): bool => $usuario->ativo && $usuario->perfil === Perfil::Administrador,
        );

        // Aprovar remarcação de prazo ou audiência (núcleo D-85a; especificação 7.4).
        Gate::define(
            'aprovar-remarcacao',
            fn (User $usuario): bool => $usuario->ativo && in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true),
        );

        // Criar, editar e ver regras de rateio: Administrador, Advogado Principal e Financeiro (D51).
        Gate::define(
            'gerir-regras-rateio',
            fn (User $usuario): bool => $usuario->ativo && in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Financeiro], true),
        );

        // Escolher regra, dar baixa, pagar honorários e liberar bloqueio: os mesmos três perfis (D51).
        Gate::define(
            'administrar-financeiro',
            fn (User $usuario): bool => $usuario->ativo && in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Financeiro], true),
        );

        // Criar, desligar e religar fluxos de tarefas (núcleo D-63b).
        Gate::define(
            'administrar-fluxos',
            fn (User $usuario): bool => $usuario->ativo && $usuario->perfil === Perfil::Administrador,
        );

        // Restaurar registro excluído e aprovar exclusão definitiva (contexto v0.2, seção 7.3).
        Gate::define(
            'restaurar-registros',
            fn (User $usuario): bool => $usuario->ativo && $usuario->perfil === Perfil::Administrador,
        );

        Gate::define(
            'aprovar-exclusao-definitiva',
            fn (User $usuario): bool => $usuario->ativo && $usuario->perfil === Perfil::Administrador,
        );

        // Concluir e reabrir tarefa (núcleo D-44; especificação 7.4; D44).
        Gate::define(
            'conferir-tarefas',
            fn (User $usuario): bool => $usuario->ativo && in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true),
        );
    }

    /**
     * Nomes curtos gravados em colunas polimórficas (ex.: solicitacoes_remarcacao),
     * em vez do nome da classe PHP.
     */
    private function registrarMapaPolimorfico(): void
    {
        Relation::morphMap([
            'prazo' => Prazo::class,
            'audiencia' => Audiencia::class,
            'tarefa' => Tarefa::class,
            'processo' => Processo::class,
            'atendimento' => Atendimento::class,
            'publicacao' => Publicacao::class,
            'contato' => Contato::class,
            'lancamento' => Lancamento::class,
            'email' => EmailSincronizado::class,
            'mensagem' => MensagemInterna::class,
            'usuario' => User::class,
            'evento' => Evento::class,
        ]);
    }

    /**
     * Senha com no mínimo 8 caracteres, pelo menos uma letra maiúscula e um
     * caractere especial (D29, docs/decisoes-complementares.md).
     */
    private function definirRegraDeSenha(): void
    {
        Password::defaults(fn (): Password => Password::min(8)
            ->symbols()
            ->rules(['regex:/\p{Lu}/u']));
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
    /**
     * Registra na auditoria cada e-mail enviado pelo mailer transacional: remetente, destinatários e assunto.
     */
    private function registrarEnviosDeEmail(): void
    {
        Event::listen(MessageSent::class, function (MessageSent $evento): void {
            if (($evento->data['mailer'] ?? null) !== EmailTransacional::MAILER) {
                return;
            }

            $mensagem = $evento->sent->getOriginalMessage();

            if (! $mensagem instanceof Email) {
                return;
            }

            app(Auditoria::class)->registrar(AcaoAuditoria::EnviarEmail, 'email_transacional', null, null, null, [
                'assunto' => $mensagem->getSubject(),
                'remetente' => collect($mensagem->getFrom())->map->getAddress()->implode(', '),
                'destinatarios' => collect($mensagem->getTo())->map->getAddress()->values()->all(),
            ]);
        });
    }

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
