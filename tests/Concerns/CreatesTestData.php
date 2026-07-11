<?php

namespace Tests\Concerns;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesTestData
{
    protected function makeRole(string $name): Role
    {
        return Role::firstOrCreate(
            ['name' => $name],
            ['label' => ucfirst($name), 'description' => ucfirst($name)],
        );
    }

    protected function makeUser(string $roleName, array $overrides = []): User
    {
        $role = $this->makeRole($roleName);

        return User::create([
            'role_id' => $role->id,
            'name' => $overrides['name'] ?? ucfirst($roleName).' '.Str::random(6),
            'email' => $overrides['email'] ?? strtolower(Str::random(10)).'@example.test',
            'password' => 'password',
            'status' => $overrides['status'] ?? 'active',
        ]);
    }

    protected function makeAdmin(array $overrides = []): User
    {
        return $this->makeUser(Role::ADMIN, $overrides);
    }

    protected function makeReceptionist(array $overrides = []): User
    {
        return $this->makeUser(Role::RECEPTIONIST, $overrides);
    }

    protected function makePharmacist(array $overrides = []): User
    {
        return $this->makeUser(Role::PHARMACIST, $overrides);
    }

    protected function makeDoctorUser(array $overrides = []): array
    {
        $user = $this->makeUser(Role::DOCTOR, $overrides);

        $doctor = Doctor::create([
            'user_id' => $user->id,
            'doctor_code' => Doctor::nextCode(),
            'doctor_name' => $user->name,
            'gender' => 'male',
            'specialization' => 'General Dentistry',
            'phone' => '012345678',
            'email' => $user->email,
            'status' => 'active',
        ]);

        return [$user, $doctor];
    }

    protected function makeDoctor(array $overrides = []): Doctor
    {
        return Doctor::create([
            'doctor_code' => Doctor::nextCode(),
            'doctor_name' => $overrides['doctor_name'] ?? 'Dr. '.Str::random(6),
            'gender' => 'female',
            'specialization' => $overrides['specialization'] ?? 'Orthodontics',
            'phone' => '012999888',
            'email' => strtolower(Str::random(10)).'@example.test',
            'status' => 'active',
        ]);
    }

    protected function makePatient(array $overrides = []): Patient
    {
        return Patient::create([
            'patient_code' => Patient::nextCode(),
            'national_id' => $overrides['national_id'] ?? null,
            'full_name' => $overrides['full_name'] ?? 'Patient '.Str::random(6),
            'gender' => 'male',
            'date_of_birth' => '1995-01-01',
            'phone' => '012111222',
            'status' => 'active',
        ]);
    }

    protected function makeAppointment(Patient $patient, Doctor $doctor, array $overrides = []): Appointment
    {
        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => $overrides['appointment_date'] ?? now()->toDateString(),
            'appointment_time' => $overrides['appointment_time'] ?? '09:00',
            'purpose' => $overrides['purpose'] ?? 'Routine checkup',
            'status' => $overrides['status'] ?? Appointment::PENDING,
        ]);
    }

    protected function makeTreatment(Patient $patient, Doctor $doctor, array $overrides = []): Treatment
    {
        return Treatment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $overrides['appointment_id'] ?? null,
            'diagnosis' => $overrides['diagnosis'] ?? 'Mild caries',
            'treatment' => $overrides['treatment'] ?? 'Filling',
            'treatment_date' => $overrides['treatment_date'] ?? now()->toDateString(),
        ]);
    }

    protected function makeMedicine(array $overrides = []): Medicine
    {
        return Medicine::create([
            'medicine_code' => Medicine::nextCode(),
            'medicine_name' => $overrides['medicine_name'] ?? 'Test Medicine '.Str::random(4),
            'category' => 'Antibiotic',
            'unit' => 'Tablet',
            'quantity' => $overrides['quantity'] ?? 100,
            'purchase_price' => 0.10,
            'selling_price' => 0.25,
            'expiry_date' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<int, array{medicine_id: int, quantity: int}>  $items
     */
    protected function makePrescription(Treatment $treatment, array $items, array $overrides = []): Prescription
    {
        $prescription = Prescription::create([
            'treatment_id' => $treatment->id,
            'patient_id' => $treatment->patient_id,
            'doctor_id' => $treatment->doctor_id,
            'prescription_date' => $overrides['prescription_date'] ?? now()->toDateString(),
            'status' => $overrides['status'] ?? Prescription::PENDING,
        ]);

        foreach ($items as $item) {
            $prescription->items()->create([
                'medicine_id' => $item['medicine_id'],
                'dosage' => $item['dosage'] ?? '500mg',
                'frequency' => $item['frequency'] ?? 'twice a day',
                'duration' => $item['duration'] ?? '5 days',
                'quantity' => $item['quantity'],
            ]);
        }

        return $prescription;
    }

    protected function makeInvoice(Patient $patient, array $overrides = []): Invoice
    {
        $invoice = Invoice::create([
            'invoice_number' => Invoice::nextNumber(),
            'patient_id' => $patient->id,
            'invoice_date' => $overrides['invoice_date'] ?? now()->toDateString(),
            'subtotal' => $overrides['subtotal'] ?? 100,
            'discount_amount' => $overrides['discount_amount'] ?? 0,
            'total_amount' => $overrides['total_amount'] ?? ($overrides['subtotal'] ?? 100) - ($overrides['discount_amount'] ?? 0),
            'status' => $overrides['status'] ?? Invoice::UNPAID,
        ]);

        $invoice->items()->create([
            'item_type' => 'other',
            'description' => 'Consultation fee',
            'quantity' => 1,
            'unit_price' => $invoice->subtotal,
            'amount' => $invoice->subtotal,
        ]);

        return $invoice;
    }
}
