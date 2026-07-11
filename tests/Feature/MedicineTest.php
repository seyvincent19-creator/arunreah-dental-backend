<?php

namespace Tests\Feature;

use Tests\TestCase;

class MedicineTest extends TestCase
{
    public function test_admin_can_create_medicine(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/medicines', [
            'medicine_name' => 'Paracetamol 500mg',
            'category' => 'Painkiller',
            'unit' => 'Tablet',
            'quantity' => 100,
            'purchase_price' => 0.05,
            'selling_price' => 0.15,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        $response->assertCreated();
        $this->assertSame('active', $response->json('medicine.status'));
    }

    public function test_pharmacist_cannot_create_or_delete_medicine(): void
    {
        $pharmacist = $this->makePharmacist();
        $medicine = $this->makeMedicine();

        $this->actingAs($pharmacist, 'sanctum')->postJson('/api/medicines', [
            'medicine_name' => 'Test',
            'category' => 'Test',
            'unit' => 'Tablet',
            'quantity' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addYear()->toDateString(),
        ])->assertStatus(403);

        $this->actingAs($pharmacist, 'sanctum')
            ->deleteJson("/api/medicines/{$medicine->id}")
            ->assertStatus(403);
    }

    public function test_pharmacist_can_view_medicines(): void
    {
        $pharmacist = $this->makePharmacist();
        $this->makeMedicine();

        $this->actingAs($pharmacist, 'sanctum')->getJson('/api/medicines')->assertOk();
    }

    public function test_receptionist_cannot_view_medicines(): void
    {
        $receptionist = $this->makeReceptionist();

        $this->actingAs($receptionist, 'sanctum')->getJson('/api/medicines')->assertStatus(403);
    }

    public function test_low_stock_filter(): void
    {
        $admin = $this->makeAdmin();
        $this->makeMedicine(['quantity' => 5]);
        $this->makeMedicine(['quantity' => 500]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/medicines?low_stock=1');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_expiry_date_must_be_in_future_on_create(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/medicines', [
            'medicine_name' => 'Expired Med',
            'category' => 'Test',
            'unit' => 'Tablet',
            'quantity' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('expiry_date');
    }
}
