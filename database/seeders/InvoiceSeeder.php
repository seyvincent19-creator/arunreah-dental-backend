<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        if (Invoice::query()->exists()) {
            return;
        }

        $treatment = Treatment::first();

        if (! $treatment) {
            return;
        }

        $receptionist = User::whereHas('role', fn ($q) => $q->where('name', Role::RECEPTIONIST))->first();

        // Fully paid invoice.
        $paidInvoice = Invoice::create([
            'invoice_number' => Invoice::nextNumber(),
            'patient_id' => $treatment->patient_id,
            'created_by' => $receptionist?->id,
            'invoice_date' => $treatment->treatment_date,
            'subtotal' => 45,
            'discount_amount' => 5,
            'total_amount' => 40,
            'status' => Invoice::UNPAID,
            'note' => 'Treatment and medicine charges.',
        ]);

        $paidInvoice->items()->createMany([
            [
                'item_type' => 'treatment',
                'treatment_id' => $treatment->id,
                'description' => $treatment->treatment,
                'quantity' => 1,
                'unit_price' => 35,
                'amount' => 35,
            ],
            [
                'item_type' => 'other',
                'description' => 'Consultation fee',
                'quantity' => 1,
                'unit_price' => 10,
                'amount' => 10,
            ],
        ]);

        $paidInvoice->payments()->create([
            'received_by' => $receptionist?->id,
            'amount' => 40,
            'payment_method' => 'cash',
            'payment_date' => $treatment->treatment_date,
        ]);

        $paidInvoice->refreshStatus();

        // Partially paid invoice.
        $partialInvoice = Invoice::create([
            'invoice_number' => Invoice::nextNumber(),
            'patient_id' => $treatment->patient_id,
            'created_by' => $receptionist?->id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => 60,
            'discount_amount' => 0,
            'total_amount' => 60,
            'status' => Invoice::UNPAID,
            'note' => null,
        ]);

        $partialInvoice->items()->create([
            'item_type' => 'other',
            'description' => 'Follow-up consultation',
            'quantity' => 1,
            'unit_price' => 60,
            'amount' => 60,
        ]);

        $partialInvoice->payments()->create([
            'received_by' => $receptionist?->id,
            'amount' => 20,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
        ]);

        $partialInvoice->refreshStatus();
    }
}
