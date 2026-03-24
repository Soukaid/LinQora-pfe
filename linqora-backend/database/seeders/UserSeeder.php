<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Créer l'entreprise de démo
        $company = Company::firstOrCreate(
            ['email' => 'contact@linqora.io'],
            [
                'name'     => 'LinQora Tech',
                'industry' => 'SaaS / Tech',
                'plan'     => 'Enterprise',
                'status'   => 'Actif',
                'website'  => 'https://linqora.io',
            ]
        );

        // Les 5 utilisateurs de démo
        $users = [
            [
                'name'       => 'Super Administrateur',
                'email'      => 'super@linqora.io',
                'password'   => 'password123',
                'role'       => 'SUPER_ADMIN',
                'company_id' => null, // le super admin n'appartient pas à une entreprise
            ],
            [
                'name'       => 'Admin LinQora Tech',
                'email'      => 'admin@linqora.io',
                'password'   => 'password123',
                'role'       => 'COMPANY_ADMIN',
                'company_id' => $company->id,
            ],
            [
                'name'       => 'Manager Événement',
                'email'      => 'manager@linqora.io',
                'password'   => 'password123',
                'role'       => 'EVENT_MANAGER',
                'company_id' => $company->id,
            ],
            [
                'name'       => 'Opérateur Scan',
                'email'      => 'scan@linqora.io',
                'password'   => 'password123',
                'role'       => 'SCAN_OPERATOR',
                'company_id' => $company->id,
            ],
            [
                'name'       => 'Jean Participant',
                'email'      => 'participant@linqora.io',
                'password'   => 'password123',
                'role'       => 'PARTICIPANT',
                'company_id' => $company->id,
            ],
        ];

        foreach ($users as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name'       => $userData['name'],
                    'password'   => bcrypt($userData['password']),
                    'role'       => $userData['role'],
                    'company_id' => $userData['company_id'],
                ]
            );
        }
    }
}