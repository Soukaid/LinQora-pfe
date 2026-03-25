<?php

namespace Database\Factories;

use App\Models\Speaker;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpeakerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nomComplet' => fake()->name(),
            'bio'        => fake()->paragraph(),
            'user_id'    => User::factory(),
        ];
    }
}
