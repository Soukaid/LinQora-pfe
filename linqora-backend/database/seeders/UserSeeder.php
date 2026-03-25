<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\Event;
use App\Models\Atelier;
use App\Models\Inscription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Créer l'entreprise de démo
        $company = Company::firstOrCreate(
            ['email' => 'contact@linqora.io'],
            [
                'name'            => 'LinQora Tech',
                'industry'        => 'SaaS / Tech',
                'secteurActivite' => 'Technologie',
                'plan'            => 'Enterprise',
                'status'          => 'Actif',
                'website'         => 'https://linqora.io',
                'siteWeb'         => 'https://linqora.io',
                'pays'            => 'Maroc',
                'ville'           => 'Casablanca',
            ]
        );

        // 2. Les utilisateurs de démo
        $users = [
            [
                'nom'           => 'Admin',
                'prenom'        => 'Super',
                'email'         => 'super@linqora.io',
                'password'      => Hash::make('password123'),
                'role'          => 'SUPER_ADMIN',
                'idEntreprise'  => null,
            ],
            [
                'nom'           => 'Tech',
                'prenom'        => 'Admin',
                'email'         => 'admin@linqora.io',
                'password'      => Hash::make('password123'),
                'role'          => 'COMPANY_ADMIN',
                'idEntreprise'  => $company->idEntreprise,
            ],
            [
                'nom'           => 'Manager',
                'prenom'        => 'Event',
                'email'         => 'manager@linqora.io',
                'password'      => Hash::make('password123'),
                'role'          => 'EVENT_MANAGER',
                'idEntreprise'  => $company->idEntreprise,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }

        // 3. Créer des données aléatoires pour le test
        Company::factory(3)->create()->each(function ($c) {
            User::factory(5)->create(['idEntreprise' => $c->idEntreprise]);
            
            Event::factory(2)->create(['idEntreprise' => $c->idEntreprise])->each(function ($e) {
                Atelier::factory(3)->create(['idEvenement' => $e->idEvenement]);
                Inscription::factory(10)->create(['idEvenement' => $e->idEvenement]);
            });
        });
    }
}
