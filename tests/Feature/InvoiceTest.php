<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    public function test_receptionist_can_create_invoice(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();

        $response = $this->actingAs($receptionist, 'sanctum')->postJson('/api/invoices', [
            'patient_id' => $patient->id,
            'invoice_date' => now()->toDateString(),
            'items' => [
                ['item_type' => 'other', 'description' => 'Consultation', 'quantity' => 1, 'unit_price' => 20],
            ],
        ]);

        $response->assertCreated();
        $this->assertSame(20.0, (float) $response->json('invoice.total_amount'));
        $this->assertSame('unpaid', $response->json('invoice.status'));
    }

    public function test_doctor_and_pharmacist_cannot_access_invoices(): void
    {
        [$doctorUser] = $this->makeDoctorUser();
        $pharmacist = $this->makePharmacist();

        $this->actingAs($doctorUser, 'sanctum')->getJson('/api/invoices')->assertStatus(403);
        $this->actingAs($pharmacist, 'sanctum')->getJson('/api/invoices')->assertStatus(403);
    }

    public function test_recording_full_payment_marks_invoice_paid(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 50]);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 50,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertCreated()->assertJsonPath('invoice.status', 'paid');
        $this->assertSame(0.0, (float) $response->json('invoice.balance_due'));
    }

    public function test_partial_payment_marks_invoice_partial(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 100]);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 40,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertCreated()->assertJsonPath('invoice.status', 'partial');
        $this->assertSame(60.0, (float) $response->json('invoice.balance_due'));
    }

    public function test_overpayment_is_rejected(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 50]);

        $response = $this->actingAs($receptionist, 'sanctum')->postJson("/api/invoices/{$invoice->id}/payments", [
            'amount' => 999,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->assertSame(Invoice::UNPAID, $invoice->fresh()->status);
    }

    public function test_paid_invoice_cannot_be_edited(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 50, 'status' => Invoice::PAID]);

        $this->actingAs($receptionist, 'sanctum')
            ->putJson("/api/invoices/{$invoice->id}", ['note' => 'changed'])
            ->assertStatus(403);
    }

    public function test_invoice_with_payments_cannot_be_deleted_until_voided(): void
    {
        $admin = $this->makeAdmin();
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 50]);

        $payment = $invoice->payments()->create([
            'amount' => 50,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);
        $invoice->refreshStatus();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/invoices/{$invoice->id}")
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/invoices/{$invoice->id}/payments/{$payment->id}")
            ->assertOk()
            ->assertJsonPath('invoice.status', 'unpaid');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/invoices/{$invoice->id}")
            ->assertOk();

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    public function test_receptionist_cannot_void_payment(): void
    {
        $receptionist = $this->makeReceptionist();
        $patient = $this->makePatient();
        $invoice = $this->makeInvoice($patient, ['subtotal' => 50]);
        $payment = $invoice->payments()->create([
            'amount' => 50,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($receptionist, 'sanctum')
            ->deleteJson("/api/invoices/{$invoice->id}/payments/{$payment->id}")
            ->assertStatus(403);
    }
}
