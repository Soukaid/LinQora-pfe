<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    public function definition(): array
    {
        $dateDebut = fake()->dateTimeBetween('+1 week', '+2 months');
        return [
            'idEntreprise'    => Company::factory(),
            'idUtilisateur'   => User::factory(),
            'title'           => fake()->sentence(3),
            'description'     => fake()->paragraphs(3, true),
            'dateDebut'       => $dateDebut,
            'dateFin'         => (clone $dateDebut)->modify('+1 day'),
            'location'        => fake()->address(),
            'capacity'        => fake()->numberBetween(50, 1000),
            'type'            => fake()->randomElement(['Présentiel', 'Hybride', 'Virtuel']),
            'mode'            => fake()->randomElement(['Public', 'Privé']),
            'status'          => fake()->randomElement(['Brouillon', 'Programmé', 'Publié']),
            'visibility'      => 'public',
            'image'           => 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&q=80&w=1000',
            'localisationGps' => fake()->latitude() . ',' . fake()->longitude(),
            'materielRequis'  => 'Ordinateur portable, Badge LinQora',
        ];
    }
}
