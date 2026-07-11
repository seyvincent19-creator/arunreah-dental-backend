<?php

namespace App\Http\Requests\Treatment;

use App\Models\Appointment;
use App\Models\Treatment;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class StoreTreatmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Treatment::class);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'diagnosis' => ['required', 'string'],
            'treatment' => ['required', 'string'],
            'treatment_note' => ['nullable', 'string'],
            'treatment_date' => ['required', 'date', 'before_or_equal:today'],
            'next_visit_date' => ['nullable', 'date', 'after:treatment_date'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            if (! $this->filled('appointment_id') || $validator->errors()->isNotEmpty()) {
                return;
            }

            $appointment = Appointment::find($this->input('appointment_id'));

            if (! $appointment) {
                return;
            }

            if ((int) $appointment->patient_id !== (int) $this->input('patient_id')) {
                $validator->errors()->add('appointment_id', 'The selected appointment does not belong to this patient.');
            }

            if ((int) $appointment->doctor_id !== (int) $this->input('doctor_id')) {
                $validator->errors()->add('appointment_id', 'The selected appointment does not belong to this doctor.');
            }
        });
    }
}
