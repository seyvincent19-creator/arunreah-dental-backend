<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Tests\TestCase;

class TreatmentTest extends TestCase
{
    public function test_doctor_can_create_treatment(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctorUser();
        $patient = $this->makePatient();

        $response = $this->actingAs($doctorUser, 'sanctum')->postJson('/api/treatments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Mild caries',
            'treatment' => 'Filling',
            'treatment_date' => now()->toDateString(),
        ]);

        $response->assertCreated();
    }

    public function test_receptionist_cannot_create_treatment(): void
    {
        $receptionist = $this->makeReceptionist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/treatments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Mild caries',
            'treatment' => 'Filling',
            'treatment_date' => now()->toDateString(),
        ]);

        $response->assertStatus(403);
    }

    public function test_creating_treatment_linked_to_appointment_marks_it_completed(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctorUser();
        $patient = $this->makePatient();
        $appointment = $this->makeAppointment($patient, $doctor, [
            'appointment_date' => now()->toDateString(),
            'status' => Appointment::CONFIRMED,
        ]);

        $this->actingAs($doctorUser, 'sanctum')->postJson('/api/treatments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'diagnosis' => 'Mild caries',
            'treatment' => 'Filling',
            'treatment_date' => now()->toDateString(),
        ])->assertCreated();

        $this->assertSame(Appointment::COMPLETED, $appointment->fresh()->status);
    }

    public function test_appointment_belonging_to_different_doctor_is_rejected(): void
    {
        [$doctorUser, $doctorA] = $this->makeDoctorUser();
        $doctorB = $this->makeDoctor();
        $patient = $this->makePatient();
        $appointment = $this->makeAppointment($patient, $doctorB);

        $response = $this->actingAs($doctorUser, 'sanctum')->postJson('/api/treatments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctorA->id,
            'appointment_id' => $appointment->id,
            'diagnosis' => 'Mild caries',
            'treatment' => 'Filling',
            'treatment_date' => now()->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('appointment_id');
    }

    public function test_doctor_cannot_update_another_doctors_treatment(): void
    {
        [$doctorUserA] = $this->makeDoctorUser();
        $doctorB = $this->makeDoctor();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctorB);

        $this->actingAs($doctorUserA, 'sanctum')
            ->putJson("/api/treatments/{$treatment->id}", ['treatment_note' => 'Hacked'])
            ->assertStatus(403);
    }

    public function test_only_admin_can_delete_treatment(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctorUser();
        $patient = $this->makePatient();
        $treatment = $this->makeTreatment($patient, $doctor);

        $this->actingAs($doctorUser, 'sanctum')
            ->deleteJson("/api/treatments/{$treatment->id}")
            ->assertStatus(403);

        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/treatments/{$treatment->id}")
            ->assertOk();
    }
}
