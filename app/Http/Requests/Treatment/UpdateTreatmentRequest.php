<?php

namespace App\Http\Requests\Treatment;

use App\Models\Appointment;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTreatmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('treatment'));
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['sometimes', 'required', 'exists:patients,id'],
            'doctor_id' => ['sometimes', 'required', 'exists:doctors,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'diagnosis' => ['sometimes', 'required', 'string'],
            'treatment' => ['sometimes', 'required', 'string'],
            'treatment_note' => ['nullable', 'string'],
            'treatment_date' => ['sometimes', 'required', 'date'],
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

            $patientId = $this->input('patient_id', $this->route('treatment')->patient_id);
            $doctorId = $this->input('doctor_id', $this->route('treatment')->doctor_id);

            if ((int) $appointment->patient_id !== (int) $patientId) {
                $validator->errors()->add('appointment_id', 'The selected appointment does not belong to this patient.');
            }

            if ((int) $appointment->doctor_id !== (int) $doctorId) {
                $validator->errors()->add('appointment_id', 'The selected appointment does not belong to this doctor.');
            }
        });
    }
}
