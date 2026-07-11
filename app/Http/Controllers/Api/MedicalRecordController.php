<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\PatientResource;
use App\Http\Resources\PrescriptionResource;
use App\Http\Resources\TreatmentResource;
use App\Models\Patient;
use App\Models\Treatment;
use Illuminate\Http\JsonResponse;

class MedicalRecordController extends Controller
{
    public function show(Patient $patient): JsonResponse
    {
        $this->authorize('viewAny', Treatment::class);

        $appointments = $patient->appointments()
            ->with(['doctor'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')
            ->get()
            ->map(fn ($appointment) => $appointment->setRelation('patient', $patient));

        $treatments = $patient->treatments()
            ->with(['doctor'])
            ->orderByDesc('treatment_date')
            ->get()
            ->map(fn ($treatment) => $treatment->setRelation('patient', $patient));

        $prescriptions = $patient->prescriptions()
            ->with(['doctor', 'items.medicine'])
            ->orderByDesc('prescription_date')
            ->get()
            ->map(fn ($prescription) => $prescription->setRelation('patient', $patient));

        return response()->json([
            'patient' => new PatientResource($patient->load('registeredBy')),
            'appointment_history' => AppointmentResource::collection($appointments),
            'treatment_history' => TreatmentResource::collection($treatments),
            'prescription_history' => PrescriptionResource::collection($prescriptions),
        ]);
    }
}
