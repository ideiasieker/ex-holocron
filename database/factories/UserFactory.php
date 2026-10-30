<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Segredo TOTP fixo dos testes (base32, 32 caracteres).
     */
    public const SEGREDO_DOIS_FATORES = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * Código de recuperação válido dos usuários com 2FA de teste.
     */
    public const CODIGO_RECUPERACAO = 'abcde-12345';

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'perfil' => Perfil::Advogado,
            'ativo' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Usuário desativado pelo administrador: não consegue entrar.
     */
    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => [
            'ativo' => false,
        ]);
    }

    /**
     * Usuário com o autenticador já cadastrado.
     */
    public function comDoisFatores(): static
    {
        return $this->state(fn (array $attributes) => [
            'dois_fatores_segredo' => self::SEGREDO_DOIS_FATORES,
            'dois_fatores_codigos_recuperacao' => [Hash::make(self::CODIGO_RECUPERACAO)],
            'dois_fatores_confirmado_em' => now(),
        ]);
    }

    /**
     * Usuário com 2FA dispensado pelo administrador (D33).
     */
    public function semDoisFatores(): static
    {
        return $this->state(fn (array $attributes) => [
            'dois_fatores_dispensado' => true,
        ]);
    }

    public function administrador(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => Perfil::Administrador,
        ]);
    }
}
