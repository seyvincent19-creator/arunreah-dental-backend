<?php

namespace Tests\Feature;

use Tests\TestCase;

class MedicalRecordTest extends TestCase
{
    public function test_admin_can_view_aggregated_medical_record(): void
    {
        $admin = $this->makeAdmin();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeAppointment($patient, $doctor);
        $treatment = $this->makeTreatment($patient, $doctor);
        $medicine = $this->makeMedicine();
        $this->makePrescription($treatment, [
            ['medicine_id' => $medicine->id, 'quantity' => 5],
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/patients/{$patient->id}/medical-record");

        $response->assertOk();
        $this->assertCount(1, $response->json('appointment_history'));
        $this->assertCount(1, $response->json('treatment_history'));
        $this->assertCount(1, $response->json('prescription_history'));
    }

    public function test_receptionist_cannot_view_medical_record(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();

        $this->actingAs($receptionist, 'sanctum')
            ->getJson("/api/patients/{$patient->id}/medical-record")
            ->assertStatus(403);
    }

    public function test_pharmacist_cannot_view_medical_record(): void
    {
        $pharmacist = $this->makePharmacist();
        $patient = $this->makePatient();

        $this->actingAs($pharmacist, 'sanctum')
            ->getJson("/api/patients/{$patient->id}/medical-record")
            ->assertStatus(403);
    }
}
