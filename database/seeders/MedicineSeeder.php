<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [
            ['medicine_name' => 'Amoxicillin 500mg', 'category' => 'Antibiotic', 'unit' => 'Capsule', 'quantity' => 200, 'purchase_price' => 0.15, 'selling_price' => 0.35, 'expiry_date' => '2027-06-30'],
            ['medicine_name' => 'Paracetamol 500mg', 'category' => 'Painkiller', 'unit' => 'Tablet', 'quantity' => 500, 'purchase_price' => 0.05, 'selling_price' => 0.15, 'expiry_date' => '2027-12-31'],
            ['medicine_name' => 'Ibuprofen 400mg', 'category' => 'Anti-inflammatory', 'unit' => 'Tablet', 'quantity' => 300, 'purchase_price' => 0.08, 'selling_price' => 0.20, 'expiry_date' => '2027-09-30'],
            ['medicine_name' => 'Chlorhexidine Mouthwash', 'category' => 'Antiseptic', 'unit' => 'Bottle', 'quantity' => 50, 'purchase_price' => 1.50, 'selling_price' => 3.00, 'expiry_date' => '2027-03-31'],
            ['medicine_name' => 'Lidocaine Gel', 'category' => 'Anesthetic', 'unit' => 'Tube', 'quantity' => 15, 'purchase_price' => 2.00, 'selling_price' => 4.50, 'expiry_date' => '2026-11-30'],
            ['medicine_name' => 'Metronidazole 400mg', 'category' => 'Antibiotic', 'unit' => 'Tablet', 'quantity' => 8, 'purchase_price' => 0.10, 'selling_price' => 0.25, 'expiry_date' => '2027-01-31'],
        ];

        foreach ($medicines as $data) {
            if (Medicine::where('medicine_name', $data['medicine_name'])->exists()) {
                continue;
            }

            Medicine::create([...$data, 'medicine_code' => Medicine::nextCode(), 'status' => 'active']);
        }
    }
}
