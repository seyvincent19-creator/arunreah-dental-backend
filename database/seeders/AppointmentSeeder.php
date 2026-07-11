<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Appointment::query()->exists()) {
            return;
        }

        $doctors = Doctor::all();
        $patients = Patient::all();
        $receptionist = User::whereHas('role', fn ($q) => $q->where('name', Role::RECEPTIONIST))->first();

        if ($doctors->isEmpty() || $patients->isEmpty()) {
            return;
        }

        $appointments = [
            ['date' => Carbon::today(), 'time' => '09:00', 'status' => Appointment::CONFIRMED, 'purpose' => 'Routine dental checkup'],
            ['date' => Carbon::today(), 'time' => '10:30', 'status' => Appointment::PENDING, 'purpose' => 'Tooth pain consultation'],
            ['date' => Carbon::today(), 'time' => '13:00', 'status' => Appointment::COMPLETED, 'purpose' => 'Teeth cleaning'],
            ['date' => Carbon::tomorrow(), 'time' => '09:30', 'status' => Appointment::PENDING, 'purpose' => 'Braces adjustment'],
            ['date' => Carbon::tomorrow(), 'time' => '11:00', 'status' => Appointment::CONFIRMED, 'purpose' => 'Wisdom tooth follow-up'],
            ['date' => Carbon::today()->subDay(), 'time' => '14:00', 'status' => Appointment::CANCELLED, 'purpose' => 'Root canal review'],
        ];

        foreach ($appointments as $i => $data) {
            Appointment::create([
                'patient_id' => $patients[$i % $patients->count()]->id,
                'doctor_id' => $doctors[$i % $doctors->count()]->id,
                'created_by' => $receptionist?->id,
                'appointment_date' => $data['date'],
                'appointment_time' => $data['time'],
                'purpose' => $data['purpose'],
                'status' => $data['status'],
                'checked_in_at' => $data['status'] === Appointment::COMPLETED ? $data['date']->copy()->setTimeFromTimeString($data['time']) : null,
            ]);
        }
    }
}
