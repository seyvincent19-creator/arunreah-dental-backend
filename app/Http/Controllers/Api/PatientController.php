<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Patient\StorePatientRequest;
use App\Http\Requests\Patient\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Patient::class);

        $patients = Patient::query()
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->trim()->isNotEmpty(), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json(PatientResource::collection($patients)->response()->getData(true));
    }

    public function store(StorePatientRequest $request): JsonResponse
    {
        $patient = Patient::create([
            ...$request->validated(),
            'patient_code' => Patient::nextCode(),
            'registered_by' => $request->user()->id,
        ])->fresh();

        return response()->json([
            'message' => 'Patient registered successfully.',
            'patient' => new PatientResource($patient),
        ], 201);
    }

    public function show(Patient $patient): JsonResponse
    {
        $this->authorize('view', $patient);

        return response()->json([
            'patient' => new PatientResource($patient->load('registeredBy')),
        ]);
    }

    public function update(UpdatePatientRequest $request, Patient $patient): JsonResponse
    {
        $patient->update($request->validated());

        return response()->json([
            'message' => 'Patient updated successfully.',
            'patient' => new PatientResource($patient->fresh()),
        ]);
    }

    public function destroy(Patient $patient): JsonResponse
    {
        $this->authorize('delete', $patient);

        $patient->delete();

        return response()->json([
            'message' => 'Patient deleted successfully.',
        ]);
    }
}
