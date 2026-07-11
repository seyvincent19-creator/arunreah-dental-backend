<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guards against N+1 regressions: query count for a list endpoint should not
 * grow with the number of records returned.
 */
class QueryEfficiencyTest extends TestCase
{
    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();
        DB::flushQueryLog();

        return $count;
    }

    /**
     * A user's `role` relation is lazily loaded once and then cached on that
     * model instance — the first authenticated request in a test pays for it,
     * subsequent ones don't. Prime it before measuring so query counts are
     * comparable across measurements using the same $user instance.
     */
    private function primeAuth(\App\Models\User $user, string $uri): void
    {
        $this->actingAs($user, 'sanctum')->getJson($uri);
    }

    public function test_appointment_index_does_not_scale_with_row_count(): void
    {
        $admin = $this->makeAdmin();
        $doctor = $this->makeDoctor();
        $this->primeAuth($admin, '/api/appointments');

        for ($i = 0; $i < 3; $i++) {
            $this->makeAppointment($this->makePatient(), $doctor, ['appointment_time' => sprintf('%02d:00', 9 + $i)]);
        }

        $queriesFor3 = $this->countQueries(function () use ($admin) {
            $this->actingAs($admin, 'sanctum')->getJson('/api/appointments')->assertOk();
        });

        for ($i = 0; $i < 5; $i++) {
            $this->makeAppointment($this->makePatient(), $doctor, ['appointment_time' => sprintf('%02d:00', 14 + $i)]);
        }

        $queriesFor8 = $this->countQueries(function () use ($admin) {
            $this->actingAs($admin, 'sanctum')->getJson('/api/appointments')->assertOk();
        });

        $this->assertSame($queriesFor3, $queriesFor8, 'Appointment index query count should not grow with row count (N+1 regression).');
    }

    public function test_prescription_index_does_not_scale_with_row_count(): void
    {
        $admin = $this->makeAdmin();
        $doctor = $this->makeDoctor();
        $medicine = $this->makeMedicine();
        $this->primeAuth($admin, '/api/prescriptions');

        $makeOne = function () use ($doctor, $medicine) {
            $patient = $this->makePatient();
            $treatment = $this->makeTreatment($patient, $doctor);
            $this->makePrescription($treatment, [['medicine_id' => $medicine->id, 'quantity' => 1]]);
        };

        $makeOne();
        $makeOne();

        $queriesFor2 = $this->countQueries(function () use ($admin) {
            $this->actingAs($admin, 'sanctum')->getJson('/api/prescriptions')->assertOk();
        });

        $makeOne();
        $makeOne();
        $makeOne();

        $queriesFor5 = $this->countQueries(function () use ($admin) {
            $this->actingAs($admin, 'sanctum')->getJson('/api/prescriptions')->assertOk();
        });

        $this->assertSame($queriesFor2, $queriesFor5, 'Prescription index query count should not grow with row count (N+1 regression).');
    }

    public function test_doctor_report_scales_by_doctor_count_only_not_by_data_volume(): void
    {
        // The doctor report intentionally runs 2 queries per doctor (appointment + treatment counts) —
        // acceptable for a small clinic's doctor roster, verified here so it stays a conscious choice.
        $admin = $this->makeAdmin();
        $doctorA = $this->makeDoctor();
        $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeAppointment($patient, $doctorA);
        $this->makeTreatment($patient, $doctorA);
        $this->primeAuth($admin, '/api/reports/doctors');

        $queryCount = $this->countQueries(function () use ($admin) {
            $this->actingAs($admin, 'sanctum')->getJson('/api/reports/doctors')->assertOk();
        });

        // 1 query to fetch doctors + 2 per doctor (appointments count, treatments count).
        $this->assertLessThanOrEqual(1 + (2 * 2), $queryCount);
    }
}
