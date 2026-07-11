<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $registeredBy = User::whereHas('role', fn ($q) => $q->where('name', Role::RECEPTIONIST))->first();

        $patients = [
            [
                'full_name' => 'Sokha Ly',
                'gender' => 'male',
                'date_of_birth' => '1992-04-12',
                'phone' => '012 111 222',
                'email' => 'sokha.ly@example.com',
                'blood_group' => 'O+',
                'address' => 'Phnom Penh, Cambodia',
            ],
            [
                'full_name' => 'Chenda Meas',
                'gender' => 'female',
                'date_of_birth' => '1998-09-03',
                'phone' => '012 222 333',
                'email' => 'chenda.meas@example.com',
                'blood_group' => 'A+',
                'allergy' => 'Penicillin',
                'address' => 'Siem Reap, Cambodia',
            ],
            [
                'full_name' => 'Ratanak Sok',
                'gender' => 'male',
                'date_of_birth' => '2005-01-20',
                'phone' => '012 333 444',
                'address' => 'Battambang, Cambodia',
            ],
        ];

        foreach ($patients as $data) {
            if (Patient::where('full_name', $data['full_name'])->where('phone', $data['phone'])->exists()) {
                continue;
            }

            Patient::create([
                ...$data,
                'patient_code' => Patient::nextCode(),
                'registered_by' => $registeredBy?->id,
                'status' => 'active',
            ]);
        }
    }
}
