<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Treatment;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const TYPES = ['patients', 'doctors', 'appointments', 'treatments', 'prescriptions', 'medicines', 'income'];

    /**
     * @return array{title: string, columns: array<int, array{key: string, label: string}>, rows: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function build(string $type, array $filters): array
    {
        [$from, $to] = $this->resolveRange($filters);
        $groupBy = in_array($filters['group_by'] ?? null, ['day', 'month', 'year'], true) ? $filters['group_by'] : null;
        $doctorId = $filters['doctor_id'] ?? null;
        $status = $filters['status'] ?? null;

        return match ($type) {
            'patients' => $this->patients($from, $to, $groupBy),
            'doctors' => $this->doctors($from, $to),
            'appointments' => $this->appointments($from, $to, $groupBy, $doctorId, $status),
            'treatments' => $this->treatments($from, $to, $groupBy, $doctorId),
            'prescriptions' => $this->prescriptions($from, $to, $groupBy, $doctorId, $status),
            'medicines' => $this->medicines($filters['low_stock'] ?? false),
            'income' => $this->income($from, $to, $groupBy),
            default => throw new \InvalidArgumentException("Unknown report type: {$type}"),
        };
    }

    private function resolveRange(array $filters): array
    {
        $from = $filters['date_from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? now()->endOfMonth()->toDateString();

        return [$from, $to];
    }

    private function periodFormat(string $groupBy): string
    {
        return match ($groupBy) {
            'day' => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year' => '%Y',
        };
    }

    private function patients(string $from, string $to, ?string $groupBy): array
    {
        $query = Patient::query()->whereBetween('created_at', ["{$from} 00:00:00", "{$to} 23:59:59"]);

        if ($groupBy) {
            $rows = (clone $query)
                ->select(DB::raw("DATE_FORMAT(created_at, '{$this->periodFormat($groupBy)}') as period"), DB::raw('COUNT(*) as total'))
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->map(fn ($row) => ['period' => $row->period, 'total' => $row->total])
                ->toArray();

            return [
                'title' => 'Patient Registrations',
                'columns' => [
                    ['key' => 'period', 'label' => 'Period'],
                    ['key' => 'total', 'label' => 'New Patients'],
                ],
                'rows' => $rows,
                'summary' => ['total_new_patients' => array_sum(array_column($rows, 'total'))],
            ];
        }

        $rows = $query->orderByDesc('created_at')->get()->map(fn (Patient $p) => [
            'patient_code' => $p->patient_code,
            'full_name' => $p->full_name,
            'gender' => $p->gender,
            'phone' => $p->phone,
            'status' => $p->status,
            'registered_on' => $p->created_at->format('Y-m-d'),
        ])->toArray();

        return [
            'title' => 'Patient Report',
            'columns' => [
                ['key' => 'patient_code', 'label' => 'Code'],
                ['key' => 'full_name', 'label' => 'Full Name'],
                ['key' => 'gender', 'label' => 'Gender'],
                ['key' => 'phone', 'label' => 'Phone'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'registered_on', 'label' => 'Registered On'],
            ],
            'rows' => $rows,
            'summary' => ['total_patients' => count($rows)],
        ];
    }

    private function doctors(string $from, string $to): array
    {
        $rows = Doctor::query()->orderBy('doctor_name')->get()->map(function (Doctor $doctor) use ($from, $to) {
            $appointmentsCount = $doctor->appointments()->whereBetween('appointment_date', [$from, $to])->count();
            $treatmentsCount = $doctor->treatments()->whereBetween('treatment_date', [$from, $to])->count();

            return [
                'doctor_code' => $doctor->doctor_code,
                'doctor_name' => $doctor->doctor_name,
                'specialization' => $doctor->specialization,
                'appointments_count' => $appointmentsCount,
                'treatments_count' => $treatmentsCount,
            ];
        })->toArray();

        return [
            'title' => 'Doctor Report',
            'columns' => [
                ['key' => 'doctor_code', 'label' => 'Code'],
                ['key' => 'doctor_name', 'label' => 'Name'],
                ['key' => 'specialization', 'label' => 'Specialization'],
                ['key' => 'appointments_count', 'label' => 'Appointments'],
                ['key' => 'treatments_count', 'label' => 'Treatments'],
            ],
            'rows' => $rows,
            'summary' => ['total_doctors' => count($rows)],
        ];
    }

    private function appointments(string $from, string $to, ?string $groupBy, ?int $doctorId, ?string $status): array
    {
        $query = Appointment::query()
            ->whereBetween('appointment_date', [$from, $to])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($status, fn ($q) => $q->where('status', $status));

        if ($groupBy) {
            $rows = (clone $query)
                ->select(DB::raw("DATE_FORMAT(appointment_date, '{$this->periodFormat($groupBy)}') as period"), 'status', DB::raw('COUNT(*) as total'))
                ->groupBy('period', 'status')
                ->orderBy('period')
                ->get()
                ->groupBy('period')
                ->map(function ($group, $period) {
                    $byStatus = $group->pluck('total', 'status');

                    return [
                        'period' => $period,
                        'pending' => (int) ($byStatus['pending'] ?? 0),
                        'confirmed' => (int) ($byStatus['confirmed'] ?? 0),
                        'completed' => (int) ($byStatus['completed'] ?? 0),
                        'cancelled' => (int) ($byStatus['cancelled'] ?? 0),
                        'total' => (int) $group->sum('total'),
                    ];
                })
                ->values()
                ->toArray();

            return [
                'title' => 'Appointment Report',
                'columns' => [
                    ['key' => 'period', 'label' => 'Period'],
                    ['key' => 'pending', 'label' => 'Pending'],
                    ['key' => 'confirmed', 'label' => 'Confirmed'],
                    ['key' => 'completed', 'label' => 'Completed'],
                    ['key' => 'cancelled', 'label' => 'Cancelled'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
                'rows' => $rows,
                'summary' => ['total_appointments' => array_sum(array_column($rows, 'total'))],
            ];
        }

        $rows = $query->with(['patient', 'doctor'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get()
            ->map(fn (Appointment $a) => [
                'date' => $a->appointment_date->format('Y-m-d'),
                'time' => substr($a->appointment_time, 0, 5),
                'patient' => $a->patient->full_name,
                'doctor' => $a->doctor->doctor_name,
                'purpose' => $a->purpose,
                'status' => $a->status,
            ])->toArray();

        return [
            'title' => 'Appointment Report',
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'time', 'label' => 'Time'],
                ['key' => 'patient', 'label' => 'Patient'],
                ['key' => 'doctor', 'label' => 'Doctor'],
                ['key' => 'purpose', 'label' => 'Purpose'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['total_appointments' => count($rows)],
        ];
    }

    private function treatments(string $from, string $to, ?string $groupBy, ?int $doctorId): array
    {
        $query = Treatment::query()
            ->whereBetween('treatment_date', [$from, $to])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId));

        if ($groupBy) {
            $rows = (clone $query)
                ->select(DB::raw("DATE_FORMAT(treatment_date, '{$this->periodFormat($groupBy)}') as period"), DB::raw('COUNT(*) as total'))
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->map(fn ($row) => ['period' => $row->period, 'total' => $row->total])
                ->toArray();

            return [
                'title' => 'Treatment Report',
                'columns' => [
                    ['key' => 'period', 'label' => 'Period'],
                    ['key' => 'total', 'label' => 'Treatments'],
                ],
                'rows' => $rows,
                'summary' => ['total_treatments' => array_sum(array_column($rows, 'total'))],
            ];
        }

        $rows = $query->with(['patient', 'doctor'])
            ->orderByDesc('treatment_date')
            ->get()
            ->map(fn (Treatment $t) => [
                'date' => $t->treatment_date->format('Y-m-d'),
                'patient' => $t->patient->full_name,
                'doctor' => $t->doctor->doctor_name,
                'diagnosis' => $t->diagnosis,
                'treatment' => $t->treatment,
                'next_visit' => $t->next_visit_date?->format('Y-m-d') ?? '-',
            ])->toArray();

        return [
            'title' => 'Treatment Report',
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'patient', 'label' => 'Patient'],
                ['key' => 'doctor', 'label' => 'Doctor'],
                ['key' => 'diagnosis', 'label' => 'Diagnosis'],
                ['key' => 'treatment', 'label' => 'Treatment'],
                ['key' => 'next_visit', 'label' => 'Next Visit'],
            ],
            'rows' => $rows,
            'summary' => ['total_treatments' => count($rows)],
        ];
    }

    private function prescriptions(string $from, string $to, ?string $groupBy, ?int $doctorId, ?string $status): array
    {
        $query = Prescription::query()
            ->whereBetween('prescription_date', [$from, $to])
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($status, fn ($q) => $q->where('status', $status));

        if ($groupBy) {
            $rows = (clone $query)
                ->select(DB::raw("DATE_FORMAT(prescription_date, '{$this->periodFormat($groupBy)}') as period"), 'status', DB::raw('COUNT(*) as total'))
                ->groupBy('period', 'status')
                ->orderBy('period')
                ->get()
                ->groupBy('period')
                ->map(function ($group, $period) {
                    $byStatus = $group->pluck('total', 'status');

                    return [
                        'period' => $period,
                        'pending' => (int) ($byStatus['pending'] ?? 0),
                        'dispensed' => (int) ($byStatus['dispensed'] ?? 0),
                        'total' => (int) $group->sum('total'),
                    ];
                })
                ->values()
                ->toArray();

            return [
                'title' => 'Prescription Report',
                'columns' => [
                    ['key' => 'period', 'label' => 'Period'],
                    ['key' => 'pending', 'label' => 'Pending'],
                    ['key' => 'dispensed', 'label' => 'Dispensed'],
                    ['key' => 'total', 'label' => 'Total'],
                ],
                'rows' => $rows,
                'summary' => ['total_prescriptions' => array_sum(array_column($rows, 'total'))],
            ];
        }

        $rows = $query->with(['patient', 'doctor', 'items'])
            ->orderByDesc('prescription_date')
            ->get()
            ->map(fn (Prescription $p) => [
                'date' => $p->prescription_date->format('Y-m-d'),
                'patient' => $p->patient->full_name,
                'doctor' => $p->doctor->doctor_name,
                'items_count' => $p->items->count(),
                'status' => $p->status,
            ])->toArray();

        return [
            'title' => 'Prescription Report',
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'patient', 'label' => 'Patient'],
                ['key' => 'doctor', 'label' => 'Doctor'],
                ['key' => 'items_count', 'label' => 'Items'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['total_prescriptions' => count($rows)],
        ];
    }

    private function medicines(bool $lowStockOnly): array
    {
        $rows = Medicine::query()
            ->when($lowStockOnly, fn ($q) => $q->where('quantity', '<=', 20))
            ->orderBy('medicine_name')
            ->get()
            ->map(fn (Medicine $m) => [
                'medicine_code' => $m->medicine_code,
                'medicine_name' => $m->medicine_name,
                'category' => $m->category,
                'quantity' => $m->quantity,
                'unit' => $m->unit,
                'selling_price' => (float) $m->selling_price,
                'expiry_date' => $m->expiry_date->format('Y-m-d'),
                'status' => $m->status,
            ])->toArray();

        return [
            'title' => 'Medicine Report',
            'columns' => [
                ['key' => 'medicine_code', 'label' => 'Code'],
                ['key' => 'medicine_name', 'label' => 'Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'quantity', 'label' => 'Quantity'],
                ['key' => 'unit', 'label' => 'Unit'],
                ['key' => 'selling_price', 'label' => 'Selling Price'],
                ['key' => 'expiry_date', 'label' => 'Expiry Date'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                'total_medicines' => count($rows),
                'low_stock_count' => Medicine::where('quantity', '<=', 20)->count(),
            ],
        ];
    }

    private function income(string $from, string $to, ?string $groupBy): array
    {
        $query = Payment::query()->whereBetween('payment_date', [$from, $to]);

        if ($groupBy) {
            $rows = (clone $query)
                ->select(DB::raw("DATE_FORMAT(payment_date, '{$this->periodFormat($groupBy)}') as period"), DB::raw('COUNT(*) as total_payments'), DB::raw('SUM(amount) as total_amount'))
                ->groupBy('period')
                ->orderBy('period')
                ->get()
                ->map(fn ($row) => [
                    'period' => $row->period,
                    'total_payments' => $row->total_payments,
                    'total_amount' => (float) $row->total_amount,
                ])->toArray();

            return [
                'title' => 'Income Report',
                'columns' => [
                    ['key' => 'period', 'label' => 'Period'],
                    ['key' => 'total_payments', 'label' => 'Payments'],
                    ['key' => 'total_amount', 'label' => 'Total Amount'],
                ],
                'rows' => $rows,
                'summary' => ['grand_total' => array_sum(array_column($rows, 'total_amount'))],
            ];
        }

        $rows = $query->with(['invoice.patient'])
            ->orderByDesc('payment_date')
            ->get()
            ->map(fn (Payment $p) => [
                'date' => $p->payment_date->format('Y-m-d'),
                'invoice_number' => $p->invoice->invoice_number,
                'patient' => $p->invoice->patient->full_name,
                'method' => $p->payment_method,
                'amount' => (float) $p->amount,
            ])->toArray();

        return [
            'title' => 'Income Report',
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'invoice_number', 'label' => 'Invoice #'],
                ['key' => 'patient', 'label' => 'Patient'],
                ['key' => 'method', 'label' => 'Method'],
                ['key' => 'amount', 'label' => 'Amount'],
            ],
            'rows' => $rows,
            'summary' => ['grand_total' => array_sum(array_column($rows, 'amount'))],
        ];
    }
}
