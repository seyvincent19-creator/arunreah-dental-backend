<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Database\Seeder;

class PrescriptionSeeder extends Seeder
{
    public function run(): void
    {
        if (Prescription::query()->exists()) {
            return;
        }

        $treatment = Treatment::first();

        if (! $treatment) {
            return;
        }

        $doctorUser = User::whereHas('role', fn ($q) => $q->where('name', Role::DOCTOR))->first();
        $amoxicillin = Medicine::where('medicine_name', 'Amoxicillin 500mg')->first();
        $paracetamol = Medicine::where('medicine_name', 'Paracetamol 500mg')->first();

        if (! $amoxicillin || ! $paracetamol) {
            return;
        }

        $prescription = Prescription::create([
            'treatment_id' => $treatment->id,
            'patient_id' => $treatment->patient_id,
            'doctor_id' => $treatment->doctor_id,
            'created_by' => $doctorUser?->id,
            'prescription_date' => $treatment->treatment_date,
            'note' => 'Take medicines after meals.',
            'status' => Prescription::PENDING,
        ]);

        $prescription->items()->createMany([
            [
                'medicine_id' => $amoxicillin->id,
                'dosage' => '500mg',
                'frequency' => '3 times a day',
                'duration' => '5 days',
                'instruction' => 'After meals',
                'quantity' => 15,
            ],
            [
                'medicine_id' => $paracetamol->id,
                'dosage' => '500mg',
                'frequency' => '2 times a day',
                'duration' => '3 days',
                'instruction' => 'When in pain',
                'quantity' => 6,
            ],
        ]);
    }
}
