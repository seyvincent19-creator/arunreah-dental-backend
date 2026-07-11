<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'role' => Role::ADMIN,
                'name' => 'System Administrator',
                'email' => 'admin@arunreah.clinic',
            ],
            [
                'role' => Role::DOCTOR,
                'name' => 'Dr. Sophea Chan',
                'email' => 'doctor@arunreah.clinic',
            ],
            [
                'role' => Role::RECEPTIONIST,
                'name' => 'Receptionist Dara',
                'email' => 'receptionist@arunreah.clinic',
            ],
            [
                'role' => Role::PHARMACIST,
                'name' => 'Pharmacist Vanna',
                'email' => 'pharmacist@arunreah.clinic',
            ],
        ];

        foreach ($users as $data) {
            $role = Role::where('name', $data['role'])->first();

            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'role_id' => $role->id,
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'status' => 'active',
                ]
            );
        }
    }
}
