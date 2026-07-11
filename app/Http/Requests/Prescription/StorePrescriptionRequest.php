<?php

namespace App\Http\Requests\Prescription;

use App\Models\Prescription;
use App\Models\Treatment;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class StorePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Prescription::class);
    }

    public function rules(): array
    {
        return [
            'treatment_id' => ['required', 'exists:treatments,id'],
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'prescription_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.dosage' => ['required', 'string', 'max:100'],
            'items.*.frequency' => ['required', 'string', 'max:100'],
            'items.*.duration' => ['required', 'string', 'max:100'],
            'items.*.instruction' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            if (! $this->filled('treatment_id') || $validator->errors()->isNotEmpty()) {
                return;
            }

            $treatment = Treatment::find($this->input('treatment_id'));

            if (! $treatment) {
                return;
            }

            if ((int) $treatment->patient_id !== (int) $this->input('patient_id')) {
                $validator->errors()->add('treatment_id', 'The selected treatment does not belong to this patient.');
            }

            if ((int) $treatment->doctor_id !== (int) $this->input('doctor_id')) {
                $validator->errors()->add('treatment_id', 'The selected treatment does not belong to this doctor.');
            }
        });
    }
}
