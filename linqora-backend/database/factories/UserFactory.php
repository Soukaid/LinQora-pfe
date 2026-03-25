<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'idEntreprise'   => Company::factory(),
            'nom'            => fake()->lastName(),
            'prenom'         => fake()->firstName(),
            'email'          => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'       => static::$password ??= Hash::make('password'),
            'telephone'      => fake()->phoneNumber(),
            'cin'            => fake()->bothify('??######'),
            'dateNaissance'  => fake()->date(),
            'ville'          => fake()->city(),
            'adresse'        => fake()->address(),
            'role'           => fake()->randomElement(['PARTICIPANT', 'EVENT_MANAGER', 'COMPANY_ADMIN']),
            'status'         => fake()->randomElement(['Disponible', 'En rendez-vous', 'Absent']),
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'SUPER_ADMIN',
            'idEntreprise' => null,
        ]);
    }
}
