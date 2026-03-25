<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'idEvenement'      => Event::factory(),
            'idUtilisateur'    => User::factory(),
            'first_name'       => fake()->firstName(),
            'last_name'        => fake()->lastName(),
            'email'            => fake()->unique()->safeEmail(),
            'organisation'     => fake()->company(),
            'job_title'        => fake()->jobTitle(),
            'status'           => fake()->randomElement(['En attente', 'Présent', 'Absent']),
            'ticket_type'      => fake()->randomElement(['Standard', 'Premium', 'VIP']),
            'codeQr'           => Str::uuid()->toString(),
            'dateInscr'        => now(),
            'aPaye'            => fake()->boolean(),
            'presentGlobal'    => false,
            'dateConfirmation' => null,
        ];
    }
}
