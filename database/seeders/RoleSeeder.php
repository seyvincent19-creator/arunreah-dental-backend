<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => Role::ADMIN, 'label' => 'Administrator', 'description' => 'Full system access'],
            ['name' => Role::DOCTOR, 'label' => 'Doctor', 'description' => 'Manages patients, treatments and prescriptions'],
            ['name' => Role::RECEPTIONIST, 'label' => 'Receptionist', 'description' => 'Manages patient registration and appointments'],
            ['name' => Role::PHARMACIST, 'label' => 'Pharmacist', 'description' => 'Manages medicine inventory and dispensing'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
