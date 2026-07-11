<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    public function test_receptionist_can_create_appointment(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $doctor = $this->makeDoctor();

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '09:00',
            'purpose' => 'Checkup',
        ]);

        $response->assertCreated()->assertJsonPath('appointment.status', 'pending');
    }

    public function test_doctor_cannot_create_appointment(): void
    {
        [$doctorUser] = $this->makeDoctorUser();
        $patient = $this->makePatient();
        $doctor = $this->makeDoctor();

        $response = $this->actingAs($doctorUser, 'sanctum')->postJson('/api/appointments', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '09:00',
            'purpose' => 'Checkup',
        ]);

        $response->assertStatus(403);
    }

    public function test_double_booking_the_same_doctor_slot_is_rejected(): void
    {
        $receptionist = $this->makeReceptionist();
        $patientA = $this->makePatient();
        $patientB = $this->makePatient();
        $doctor = $this->makeDoctor();

        $this->makeAppointment($patientA, $doctor, [
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '10:00:00',
        ]);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/appointments', [
            'patient_id' => $patientB->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '10:00',
            'purpose' => 'Checkup',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('appointment_time');
    }

    public function test_cancelled_appointment_does_not_block_the_slot(): void
    {
        $receptionist = $this->makeReceptionist();
        $patientA = $this->makePatient();
        $patientB = $this->makePatient();
        $doctor = $this->makeDoctor();

        $this->makeAppointment($patientA, $doctor, [
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '10:00:00',
            'status' => Appointment::CANCELLED,
        ]);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/appointments', [
            'patient_id' => $patientB->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time' => '10:00',
            'purpose' => 'Checkup',
        ]);

        $response->assertCreated();
    }

    public function test_doctor_only_sees_their_own_appointments(): void
    {
        [$doctorUserA, $doctorA] = $this->makeDoctorUser();
        $doctorB = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($patient, $doctorA);
        $this->makeAppointment($patient, $doctorB);

        $response = $this->actingAs($doctorUserA, 'sanctum')->getJson('/api/appointments');

        $response->assertOk();
        $rows = $response->json('data');
        $this->assertCount(1, $rows);
        $this->assertSame($doctorA->id, $rows[0]['doctor']['id']);
    }

    public function test_appointment_workflow_transitions(): void
    {
        $admin = $this->makeAdmin();
        $receptionist = $this->makeReceptionist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $appointment = $this->makeAppointment($patient, $doctor);

        $this->actingAs($receptionist, 'sanctum')
            ->postJson("/api/appointments/{$appointment->id}/approve")
            ->assertOk()
            ->assertJsonPath('appointment.status', 'confirmed');

        $this->actingAs($receptionist, 'sanctum')
            ->postJson("/api/appointments/{$appointment->id}/check-in")
            ->assertOk()
            ->assertJsonPath('appointment.checked_in_at', fn ($value) => $value !== null);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/appointments/{$appointment->id}/complete")
            ->assertOk()
            ->assertJsonPath('appointment.status', 'completed');
    }

    public function test_receptionist_cannot_delete_appointment(): void
    {
        $receptionist = $this->makeReceptionist();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $appointment = $this->makeAppointment($patient, $doctor);

        $this->actingAs($receptionist, 'sanctum')
            ->deleteJson("/api/appointments/{$appointment->id}")
            ->assertStatus(403);
    }
}
