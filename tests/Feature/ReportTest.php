<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportTest extends TestCase
{
    public function test_admin_can_generate_every_report_type(): void
    {
        $admin = $this->makeAdmin();
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeAppointment($patient, $doctor);
        $this->makeTreatment($patient, $doctor);
        $this->makeMedicine();

        foreach (['patients', 'doctors', 'appointments', 'treatments', 'prescriptions', 'medicines', 'income'] as $type) {
            $this->actingAs($admin, 'sanctum')
                ->getJson("/api/reports/{$type}")
                ->assertOk()
                ->assertJsonStructure(['title', 'columns', 'rows', 'summary']);
        }
    }

    public function test_doctor_is_restricted_to_clinical_report_types(): void
    {
        [$doctorUser] = $this->makeDoctorUser();

        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/appointments')->assertOk();
        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/treatments')->assertOk();
        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/prescriptions')->assertOk();

        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/patients')->assertStatus(403);
        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/doctors')->assertStatus(403);
        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/medicines')->assertStatus(403);
        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/reports/income')->assertStatus(403);
    }

    public function test_receptionist_and_pharmacist_cannot_access_reports(): void
    {
        $receptionist = $this->makeReceptionist();
        $pharmacist = $this->makePharmacist();

        $this->actingAs($receptionist, 'sanctum')->getJson('/api/reports/appointments')->assertStatus(403);
        $this->actingAs($pharmacist, 'sanctum')->getJson('/api/reports/medicines')->assertStatus(403);
    }

    public function test_doctor_report_results_are_scoped_to_their_own_doctor_record(): void
    {
        [$doctorUserA, $doctorA] = $this->makeDoctorUser();
        $doctorB = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($patient, $doctorA);
        $this->makeAppointment($patient, $doctorB);

        $response = $this->actingAs($doctorUserA, 'sanctum')->getJson('/api/reports/appointments');

        $response->assertOk();
        $rows = $response->json('rows');
        $this->assertCount(1, $rows);
        $this->assertSame($doctorA->doctor_name, $rows[0]['doctor']);
    }

    public function test_unknown_report_type_returns_404(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'sanctum')->getJson('/api/reports/not-a-real-type')->assertStatus(404);
    }

    public function test_pdf_export_returns_pdf_content_type(): void
    {
        $admin = $this->makeAdmin();
        $this->makeMedicine();

        $response = $this->actingAs($admin, 'sanctum')->get('/api/reports/medicines?export=pdf');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_excel_export_returns_spreadsheet_content_type(): void
    {
        $admin = $this->makeAdmin();
        $this->makeMedicine();

        $response = $this->actingAs($admin, 'sanctum')->get('/api/reports/medicines?export=excel');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));
    }

    public function test_admin_dashboard_analytics_endpoint(): void
    {
        $admin = $this->makeAdmin();
        [$doctorUser] = $this->makeDoctorUser();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard/analytics')
            ->assertOk()
            ->assertJsonStructure(['appointments_by_month', 'patient_registrations_by_month', 'revenue_by_month', 'medicine_stock']);

        $this->actingAs($doctorUser, 'sanctum')
            ->getJson('/api/dashboard/analytics')
            ->assertStatus(403);
    }
}
