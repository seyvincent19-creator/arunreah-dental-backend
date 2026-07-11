<?php

namespace Tests\Feature;

use Tests\TestCase;

class DoctorTest extends TestCase
{
    public function test_admin_can_create_doctor(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/doctors', [
            'doctor_name' => 'Dr. Test',
            'gender' => 'male',
            'specialization' => 'Endodontics',
            'phone' => '012345678',
            'email' => 'dr.test@example.com',
        ]);

        $response->assertCreated();
        $this->assertSame('active', $response->json('doctor.status'));
        $this->assertNotNull($response->json('doctor.doctor_code'));
    }

    public function test_receptionist_cannot_create_doctor(): void
    {
        $receptionist = $this->makeReceptionist();

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/doctors', [
            'doctor_name' => 'Dr. Test',
            'gender' => 'male',
            'specialization' => 'Endodontics',
            'phone' => '012345678',
            'email' => 'dr.test@example.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_receptionist_can_view_doctor_list(): void
    {
        $receptionist = $this->makeReceptionist();
        $this->makeDoctor();

        $this->actingAs($receptionist, 'sanctum')->getJson('/api/doctors')->assertOk();
    }

    public function test_pharmacist_cannot_view_doctor_list(): void
    {
        $pharmacist = $this->makePharmacist();

        $this->actingAs($pharmacist, 'sanctum')->getJson('/api/doctors')->assertStatus(403);
    }

    public function test_admin_can_update_and_delete_doctor(): void
    {
        $admin = $this->makeAdmin();
        $doctor = $this->makeDoctor();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/doctors/{$doctor->id}", ['specialization' => 'Pediatric Dentistry'])
            ->assertOk()
            ->assertJsonPath('doctor.specialization', 'Pediatric Dentistry');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/doctors/{$doctor->id}")
            ->assertOk();

        $this->assertSoftDeleted('doctors', ['id' => $doctor->id]);
    }

    public function test_doctor_search_filters_by_specialization(): void
    {
        $admin = $this->makeAdmin();
        $this->makeDoctor(['specialization' => 'Orthodontics']);
        $this->makeDoctor(['specialization' => 'Oral Surgery']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/doctors?search=Ortho');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Orthodontics', $response->json('data.0.specialization'));
    }
}
