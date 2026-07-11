<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor_code' => $this->doctor_code,
            'doctor_name' => $this->doctor_name,
            'gender' => $this->gender,
            'specialization' => $this->specialization,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at,
        ];
    }
}
