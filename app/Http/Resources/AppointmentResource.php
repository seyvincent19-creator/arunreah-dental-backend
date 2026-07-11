<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appointment_date' => $this->appointment_date?->format('Y-m-d'),
            'appointment_time' => $this->appointment_time,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'remark' => $this->remark,
            'checked_in_at' => $this->checked_in_at,
            'patient' => [
                'id' => $this->patient->id,
                'patient_code' => $this->patient->patient_code,
                'full_name' => $this->patient->full_name,
                'phone' => $this->patient->phone,
            ],
            'doctor' => [
                'id' => $this->doctor->id,
                'doctor_code' => $this->doctor->doctor_code,
                'doctor_name' => $this->doctor->doctor_name,
                'specialization' => $this->doctor->specialization,
            ],
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->name),
            'created_at' => $this->created_at,
        ];
    }
}
