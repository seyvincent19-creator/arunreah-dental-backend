<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Treatment\StoreTreatmentRequest;
use App\Http\Requests\Treatment\UpdateTreatmentRequest;
use App\Http\Resources\TreatmentResource;
use App\Models\Appointment;
use App\Models\Treatment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TreatmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Treatment::class);

        $treatments = Treatment::query()
            ->with(['patient', 'doctor'])
            ->when($request->filled('patient_id'), fn ($query) => $query->where('patient_id', $request->integer('patient_id')))
            ->when($request->filled('doctor_id'), fn ($query) => $query->where('doctor_id', $request->integer('doctor_id')))
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->whereHas('patient', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('treatment_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json(TreatmentResource::collection($treatments)->response()->getData(true));
    }

    public function store(StoreTreatmentRequest $request): JsonResponse
    {
        $treatment = Treatment::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ])->fresh(['patient', 'doctor']);

        if ($treatment->appointment_id) {
            Appointment::where('id', $treatment->appointment_id)
                ->where('status', '!=', Appointment::CANCELLED)
                ->update(['status' => Appointment::COMPLETED]);
        }

        return response()->json([
            'message' => 'Treatment recorded successfully.',
            'treatment' => new TreatmentResource($treatment),
        ], 201);
    }

    public function show(Treatment $treatment): JsonResponse
    {
        $this->authorize('view', $treatment);

        return response()->json([
            'treatment' => new TreatmentResource($treatment->load(['patient', 'doctor', 'createdBy'])),
        ]);
    }

    public function update(UpdateTreatmentRequest $request, Treatment $treatment): JsonResponse
    {
        $treatment->update($request->validated());

        return response()->json([
            'message' => 'Treatment updated successfully.',
            'treatment' => new TreatmentResource($treatment->fresh(['patient', 'doctor'])),
        ]);
    }

    public function destroy(Treatment $treatment): JsonResponse
    {
        $this->authorize('delete', $treatment);

        $treatment->delete();

        return response()->json([
            'message' => 'Treatment deleted successfully.',
        ]);
    }
}
