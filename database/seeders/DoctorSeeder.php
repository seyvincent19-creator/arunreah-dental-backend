<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $linkedUser = User::whereHas('role', fn ($q) => $q->where('name', Role::DOCTOR))->first();

        $doctors = [
            [
                'user_id' => $linkedUser?->id,
                'doctor_name' => $linkedUser?->name ?? 'Dr. Sophea Chan',
                'gender' => 'female',
                'specialization' => 'General Dentistry',
                'phone' => '012 345 678',
                'email' => $linkedUser?->email ?? 'doctor@arunreah.clinic',
            ],
            [
                'doctor_name' => 'Dr. Piseth Long',
                'gender' => 'male',
                'specialization' => 'Orthodontics',
                'phone' => '012 555 111',
                'email' => 'piseth.long@arunreah.clinic',
            ],
            [
                'doctor_name' => 'Dr. Sreymom Kim',
                'gender' => 'female',
                'specialization' => 'Oral Surgery',
                'phone' => '012 555 222',
                'email' => 'sreymom.kim@arunreah.clinic',
            ],
        ];

        foreach ($doctors as $data) {
            if (Doctor::where('email', $data['email'])->exists()) {
                continue;
            }

            Doctor::create([...$data, 'doctor_code' => Doctor::nextCode(), 'status' => 'active']);
        }
    }
}
