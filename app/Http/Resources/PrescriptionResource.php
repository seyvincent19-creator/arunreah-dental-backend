<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prescription_date' => $this->prescription_date?->format('Y-m-d'),
            'note' => $this->note,
            'status' => $this->status,
            'dispensed_at' => $this->dispensed_at,
            'dispensed_by' => $this->whenLoaded('dispensedBy', fn () => $this->dispensedBy?->name),
            'patient' => [
                'id' => $this->patient->id,
                'patient_code' => $this->patient->patient_code,
                'full_name' => $this->patient->full_name,
            ],
            'doctor' => [
                'id' => $this->doctor->id,
                'doctor_code' => $this->doctor->doctor_code,
                'doctor_name' => $this->doctor->doctor_name,
            ],
            'treatment_id' => $this->treatment_id,
            'items' => PrescriptionItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
        ];
    }
}
