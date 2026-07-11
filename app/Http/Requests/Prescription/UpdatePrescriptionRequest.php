<?php

namespace App\Http\Requests\Prescription;

use App\Models\Prescription;
use App\Models\Treatment;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Prescription $prescription */
        $prescription = $this->route('prescription');

        if ($prescription->status === Prescription::DISPENSED) {
            return false;
        }

        return $this->user()->can('update', $prescription);
    }

    public function rules(): array
    {
        return [
            'treatment_id' => ['sometimes', 'required', 'exists:treatments,id'],
            'patient_id' => ['sometimes', 'required', 'exists:patients,id'],
            'doctor_id' => ['sometimes', 'required', 'exists:doctors,id'],
            'prescription_date' => ['sometimes', 'required', 'date'],
            'note' => ['nullable', 'string'],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required_with:items', 'exists:medicines,id'],
            'items.*.dosage' => ['required_with:items', 'string', 'max:100'],
            'items.*.frequency' => ['required_with:items', 'string', 'max:100'],
            'items.*.duration' => ['required_with:items', 'string', 'max:100'],
            'items.*.instruction' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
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

            $patientId = $this->input('patient_id', $this->route('prescription')->patient_id);
            $doctorId = $this->input('doctor_id', $this->route('prescription')->doctor_id);

            if ((int) $treatment->patient_id !== (int) $patientId) {
                $validator->errors()->add('treatment_id', 'The selected treatment does not belong to this patient.');
            }

            if ((int) $treatment->doctor_id !== (int) $doctorId) {
                $validator->errors()->add('treatment_id', 'The selected treatment does not belong to this doctor.');
            }
        });
    }
}
