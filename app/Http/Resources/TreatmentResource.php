<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'diagnosis' => $this->diagnosis,
            'treatment' => $this->treatment,
            'treatment_note' => $this->treatment_note,
            'treatment_date' => $this->treatment_date?->format('Y-m-d'),
            'next_visit_date' => $this->next_visit_date?->format('Y-m-d'),
            'patient' => [
                'id' => $this->patient->id,
                'patient_code' => $this->patient->patient_code,
                'full_name' => $this->patient->full_name,
            ],
            'doctor' => [
                'id' => $this->doctor->id,
                'doctor_code' => $this->doctor->doctor_code,
                'doctor_name' => $this->doctor->doctor_name,
                'specialization' => $this->doctor->specialization,
            ],
            'appointment_id' => $this->appointment_id,
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->name),
            'created_at' => $this->created_at,
        ];
    }
}
