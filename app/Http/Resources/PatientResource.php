<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_code' => $this->patient_code,
            'national_id' => $this->national_id,
            'full_name' => $this->full_name,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'age' => $this->date_of_birth?->age,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'emergency_contact' => $this->emergency_contact,
            'blood_group' => $this->blood_group,
            'allergy' => $this->allergy,
            'medical_history' => $this->medical_history,
            'status' => $this->status,
            'registered_by' => $this->whenLoaded('registeredBy', fn () => $this->registeredBy?->name),
            'created_at' => $this->created_at,
        ];
    }
}
