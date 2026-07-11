<?php

namespace Tests\Feature;

use Tests\TestCase;

class PatientTest extends TestCase
{
    public function test_receptionist_can_register_patient(): void
    {
        $receptionist = $this->makeReceptionist();

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/patients', [
            'full_name' => 'Jane Doe',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'phone' => '012333444',
        ]);

        $response->assertCreated();
        $this->assertSame('active', $response->json('patient.status'));
        $this->assertNotNull($response->json('patient.patient_code'));
    }

    public function test_doctor_cannot_register_patient(): void
    {
        [$doctorUser] = $this->makeDoctorUser();

        $response = $this->actingAs($doctorUser, 'sanctum')->postJson('/api/patients', [
            'full_name' => 'Jane Doe',
            'gender' => 'female',
            'date_of_birth' => '1990-01-01',
            'phone' => '012333444',
        ]);

        $response->assertStatus(403);
    }

    public function test_doctor_can_view_patients_but_not_delete(): void
    {
        [$doctorUser] = $this->makeDoctorUser();
        $patient = $this->makePatient();

        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/patients')->assertOk();
        $this->actingAs($doctorUser, 'sanctum')->deleteJson("/api/patients/{$patient->id}")->assertStatus(403);
    }

    public function test_pharmacist_cannot_view_patients(): void
    {
        $pharmacist = $this->makePharmacist();

        $this->actingAs($pharmacist, 'sanctum')->getJson('/api/patients')->assertStatus(403);
    }

    public function test_admin_can_delete_patient(): void
    {
        $admin = $this->makeAdmin();
        $patient = $this->makePatient();

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/patients/{$patient->id}")->assertOk();
        $this->assertSoftDeleted('patients', ['id' => $patient->id]);
    }

    public function test_national_id_must_be_unique(): void
    {
        $receptionist = $this->makeReceptionist();
        $this->makePatient(['national_id' => 'ID-001']);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/patients', [
            'national_id' => 'ID-001',
            'full_name' => 'Duplicate Patient',
            'gender' => 'male',
            'date_of_birth' => '1990-01-01',
            'phone' => '012333444',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('national_id');
    }
}
