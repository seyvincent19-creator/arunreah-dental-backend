<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Appointment\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $user = $request->user();

        $appointments = Appointment::query()
            ->with(['patient', 'doctor'])
            ->when($user->hasRole(Role::DOCTOR), function ($query) use ($user) {
                $query->where('doctor_id', $user->doctor?->id ?? 0);
            })
            ->when(! $user->hasRole(Role::DOCTOR) && $request->filled('doctor_id'), fn ($query) => $query->where('doctor_id', $request->integer('doctor_id')))
            ->when($request->filled('patient_id'), fn ($query) => $query->where('patient_id', $request->integer('patient_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('appointment_date', $request->string('date')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('appointment_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('appointment_date', '<=', $request->string('date_to')))
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->whereHas('patient', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->paginate($request->integer('per_page', 10));

        return response()->json(AppointmentResource::collection($appointments)->response()->getData(true));
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = Appointment::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
            'status' => Appointment::PENDING,
        ])->fresh(['patient', 'doctor']);

        return response()->json([
            'message' => 'Appointment created successfully.',
            'appointment' => new AppointmentResource($appointment),
        ], 201);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        return response()->json([
            'appointment' => new AppointmentResource($appointment->load(['patient', 'doctor', 'createdBy'])),
        ]);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $appointment->update($request->validated());

        return response()->json([
            'message' => 'Appointment updated successfully.',
            'appointment' => new AppointmentResource($appointment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function approve(Appointment $appointment): JsonResponse
    {
        $this->authorize('changeStatus', $appointment);

        $appointment->update(['status' => Appointment::CONFIRMED]);

        return response()->json([
            'message' => 'Appointment confirmed.',
            'appointment' => new AppointmentResource($appointment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('changeStatus', $appointment);

        $appointment->update([
            'status' => Appointment::CANCELLED,
            'remark' => $request->filled('remark') ? $request->input('remark') : $appointment->remark,
        ]);

        return response()->json([
            'message' => 'Appointment cancelled.',
            'appointment' => new AppointmentResource($appointment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function complete(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('changeStatus', $appointment);

        $appointment->update([
            'status' => Appointment::COMPLETED,
            'remark' => $request->filled('remark') ? $request->input('remark') : $appointment->remark,
        ]);

        return response()->json([
            'message' => 'Appointment marked as completed.',
            'appointment' => new AppointmentResource($appointment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function checkIn(Appointment $appointment): JsonResponse
    {
        $this->authorize('checkIn', $appointment);

        $appointment->update(['checked_in_at' => now()]);

        return response()->json([
            'message' => 'Patient checked in.',
            'appointment' => new AppointmentResource($appointment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function destroy(Appointment $appointment): JsonResponse
    {
        $this->authorize('delete', $appointment);

        $appointment->delete();

        return response()->json([
            'message' => 'Appointment deleted successfully.',
        ]);
    }
}
