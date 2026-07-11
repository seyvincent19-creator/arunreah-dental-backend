<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Doctor::class);
    }

    public function rules(): array
    {
        return [
            'doctor_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:male,female,other'],
            'specialization' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'unique:doctors,email'],
            'status' => ['sometimes', 'in:active,inactive'],
        ];
    }
}
