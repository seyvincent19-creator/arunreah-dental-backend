<?php

namespace App\Http\Requests\Appointment;

use App\Models\Appointment;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['sometimes', 'required', 'exists:patients,id'],
            'doctor_id' => ['sometimes', 'required', 'exists:doctors,id'],
            'appointment_date' => ['sometimes', 'required', 'date'],
            'appointment_time' => ['sometimes', 'required', 'date_format:H:i'],
            'purpose' => ['sometimes', 'required', 'string', 'max:255'],
            'remark' => ['nullable', 'string'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->hasAny(['doctor_id', 'appointment_date', 'appointment_time'])) {
                return;
            }

            /** @var Appointment $appointment */
            $appointment = $this->route('appointment');

            $conflict = Appointment::query()
                ->where('id', '!=', $appointment->id)
                ->where('doctor_id', $this->input('doctor_id', $appointment->doctor_id))
                ->whereDate('appointment_date', $this->input('appointment_date', $appointment->appointment_date))
                ->where('appointment_time', $this->input('appointment_time', $appointment->appointment_time))
                ->active()
                ->exists();

            if ($conflict) {
                $validator->errors()->add('appointment_time', 'This time slot is already booked for the selected doctor.');
            }
        });
    }
}
