<?php

namespace Database\Factories;

use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Dados fictícios (pt_BR). Nunca usar dados de produção no ambiente de testes.
 *
 * @extends Factory<Contato>
 */
class ContatoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo_pessoa' => TipoPessoa::Fisica,
            'perfil' => PerfilContato::Contato,
            'nome' => fake('pt_BR')->name(),
            'cpf_cnpj' => fake('pt_BR')->unique()->cpf(false),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => fake('pt_BR')->cellphoneNumber(),
            'origem' => OrigemContato::Manual,
            'ativo' => true,
        ];
    }

    public function pessoaJuridica(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_pessoa' => TipoPessoa::Juridica,
            'nome' => fake('pt_BR')->company(),
            'cpf_cnpj' => fake('pt_BR')->unique()->cnpj(false),
        ]);
    }

    public function cliente(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => PerfilContato::Cliente,
        ]);
    }

    public function semDocumento(): static
    {
        return $this->state(fn (array $attributes) => [
            'cpf_cnpj' => null,
        ]);
    }
}
