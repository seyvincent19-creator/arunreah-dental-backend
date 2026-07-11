<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Database\Seeder;

class TreatmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Treatment::query()->exists()) {
            return;
        }

        $doctorUser = User::whereHas('role', fn ($q) => $q->where('name', Role::DOCTOR))->first();

        $completedAppointments = Appointment::where('status', Appointment::COMPLETED)->get();

        foreach ($completedAppointments as $appointment) {
            Treatment::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
                'appointment_id' => $appointment->id,
                'created_by' => $doctorUser?->id,
                'diagnosis' => 'Mild dental caries on lower molar',
                'treatment' => 'Dental filling and cleaning',
                'treatment_note' => 'Patient tolerated procedure well, advised on oral hygiene.',
                'treatment_date' => $appointment->appointment_date,
                'next_visit_date' => $appointment->appointment_date->copy()->addMonths(6),
            ]);
        }
    }
}
