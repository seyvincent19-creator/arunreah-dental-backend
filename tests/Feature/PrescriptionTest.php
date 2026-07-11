<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrescriptionTest extends TestCase
{
    public function test_doctor_can_create_prescription_with_items(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctorUser();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine();

        $response = $this->actingAs($doctorUser, 'sanctum')->postJson('/api/prescriptions', [
            'treatment_id' => $treatment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'prescription_date' => now()->toDateString(),
            'items' => [
                ['medicine_id' => $medicine->id, 'dosage' => '500mg', 'frequency' => '2x/day', 'duration' => '5 days', 'quantity' => 10],
            ],
        ]);

        $response->assertCreated()->assertJsonPath('prescription.status', 'pending');
    }

    public function test_pharmacist_cannot_create_prescription(): void
    {
        $pharmacist = $this->makePharmacist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine();

        $response = $this->actingAs($pharmacist, 'sanctum')->postJson('/api/prescriptions', [
            'treatment_id' => $treatment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'prescription_date' => now()->toDateString(),
            'items' => [
                ['medicine_id' => $medicine->id, 'dosage' => '500mg', 'frequency' => '2x/day', 'duration' => '5 days', 'quantity' => 10],
            ],
        ]);

        $response->assertStatus(403);
    }

    public function test_dispensing_decrements_medicine_stock(): void
    {
        $pharmacist = $this->makePharmacist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine(['quantity' => 50]);
        $prescription = $this->makePrescription($treatment, [
            ['medicine_id' => $medicine->id, 'quantity' => 20],
        ]);

        $response = $this->actingAs($pharmacist, 'sanctum')->postJson("/api/prescriptions/{$prescription->id}/dispense");

        $response->assertOk()->assertJsonPath('prescription.status', 'dispensed');
        $this->assertSame(30, $medicine->fresh()->quantity);
    }

    public function test_dispensing_with_insufficient_stock_is_rejected_and_rolls_back(): void
    {
        $pharmacist = $this->makePharmacist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $lowStockMedicine = $this->makeMedicine(['quantity' => 5]);
        $sufficientMedicine = $this->makeMedicine(['quantity' => 100]);

        $prescription = $this->makePrescription($treatment, [
            ['medicine_id' => $sufficientMedicine->id, 'quantity' => 10],
            ['medicine_id' => $lowStockMedicine->id, 'quantity' => 10],
        ]);

        $response = $this->actingAs($pharmacist, 'sanctum')->postJson("/api/prescriptions/{$prescription->id}/dispense");

        $response->assertStatus(422);
        $this->assertSame('pending', $prescription->fresh()->status);
        // Neither medicine should be decremented — the whole dispense rolled back.
        $this->assertSame(100, $sufficientMedicine->fresh()->quantity);
        $this->assertSame(5, $lowStockMedicine->fresh()->quantity);
    }

    public function test_doctor_cannot_dispense(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctorUser();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine();
        $prescription = $this->makePrescription($treatment, [
            ['medicine_id' => $medicine->id, 'quantity' => 5],
        ]);

        $this->actingAs($doctorUser, 'sanctum')
            ->postJson("/api/prescriptions/{$prescription->id}/dispense")
            ->assertStatus(403);
    }

    public function test_already_dispensed_prescription_cannot_be_dispensed_again(): void
    {
        $pharmacist = $this->makePharmacist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine();
        $prescription = $this->makePrescription($treatment, [
            ['medicine_id' => $medicine->id, 'quantity' => 5],
        ], ['status' => \App\Models\Prescription::DISPENSED]);

        $this->actingAs($pharmacist, 'sanctum')
            ->postJson("/api/prescriptions/{$prescription->id}/dispense")
            ->assertStatus(422);
    }
}
