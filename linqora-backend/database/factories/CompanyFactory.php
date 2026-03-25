<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'            => fake()->company(),
            'logo'            => 'https://api.dicebear.com/7.x/initials/svg?seed=' . urlencode(fake()->company()),
            'industry'        => fake()->jobTitle(),
            'secteurActivite' => fake()->randomElement(['Technologie', 'Santé', 'Finance', 'Éducation', 'Événementiel']),
            'email'           => fake()->unique()->companyEmail(),
            'website'         => fake()->url(),
            'siteWeb'         => fake()->url(),
            'plan'            => fake()->randomElement(['Starter', 'Pro', 'Enterprise']),
            'pays'            => 'Maroc',
            'ville'           => fake()->city(),
            'status'          => fake()->randomElement(['Actif', 'En attente', 'Suspendu']),
        ];
    }
}
