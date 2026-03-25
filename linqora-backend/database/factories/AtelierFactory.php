<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

class AtelierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'idEvenement' => Event::factory(),
            'title'       => fake()->sentence(4),
            'description' => fake()->sentence(10),
            'categorie'   => fake()->randomElement(['Workshop', 'Keynote', 'Networking', 'Break']),
            'heureDebut'  => '09:00:00',
            'heureFin'    => '10:30:00',
            'salle'       => 'Salle ' . fake()->randomElement(['A', 'B', 'C', 'Auditorium']),
            'capacite'    => fake()->numberBetween(20, 100),
        ];
    }
}
