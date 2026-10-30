<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Administrador inicial (especificação funcional, seção 1): Tomas,
 * tomas@holocron.test, perfil administrador, ativo.
 *
 * A senha vem da variável de ambiente ADMIN_SENHA_INICIAL, nunca do código.
 * Idempotente: se o usuário já existe, garante perfil e situação, mas não
 * troca a senha (ela pode já ter sido alterada pelo próprio administrador).
 */
class AdministradorSeeder extends Seeder
{
    public const NOME = 'Tomas';

    public const EMAIL = 'tomas@holocron.test';

    public function run(): void
    {
        $existente = User::withTrashed()->where('email', self::EMAIL)->first();

        if ($existente?->trashed()) {
            $this->command?->warn('O administrador inicial está excluído. Restaure pelo sistema; o seeder não restaura sozinho.');

            return;
        }

        if ($existente !== null) {
            $existente->fill(['perfil' => Perfil::Administrador, 'ativo' => true])->save();
            $this->command?->info('Administrador inicial já existe. Perfil e situação conferidos; senha mantida.');

            return;
        }

        User::create([
            'name' => self::NOME,
            'email' => self::EMAIL,
            'perfil' => Perfil::Administrador,
            'ativo' => true,
            'password' => $this->senhaInicial(),
        ]);

        $this->command?->info('Administrador inicial criado. No primeiro acesso, ele cadastra o 2FA.');
    }

    /**
     * @throws RuntimeException
     */
    private function senhaInicial(): string
    {
        $senha = (string) config('auth.senha_administrador_inicial');

        if ($senha === '') {
            throw new RuntimeException('Defina ADMIN_SENHA_INICIAL no .env antes de criar o administrador inicial.');
        }

        $validacao = Validator::make(['password' => $senha], ['password' => [Password::defaults()]]);

        if ($validacao->fails()) {
            throw new RuntimeException('ADMIN_SENHA_INICIAL não segue a regra de senha (D29): '.$validacao->errors()->first('password'));
        }

        return $senha;
    }
}
