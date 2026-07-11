<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Prescription\StorePrescriptionRequest;
use App\Http\Requests\Prescription\UpdatePrescriptionRequest;
use App\Http\Resources\PrescriptionResource;
use App\Models\Medicine;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Prescription::class);

        $prescriptions = Prescription::query()
            ->with(['patient', 'doctor', 'items.medicine'])
            ->when($request->filled('patient_id'), fn ($query) => $query->where('patient_id', $request->integer('patient_id')))
            ->when($request->filled('doctor_id'), fn ($query) => $query->where('doctor_id', $request->integer('doctor_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->whereHas('patient', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('prescription_date')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json(PrescriptionResource::collection($prescriptions)->response()->getData(true));
    }

    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        $prescription = DB::transaction(function () use ($request) {
            $prescription = Prescription::create([
                'treatment_id' => $request->validated('treatment_id'),
                'patient_id' => $request->validated('patient_id'),
                'doctor_id' => $request->validated('doctor_id'),
                'prescription_date' => $request->validated('prescription_date'),
                'note' => $request->validated('note'),
                'created_by' => $request->user()->id,
                'status' => Prescription::PENDING,
            ]);

            foreach ($request->validated('items') as $item) {
                $prescription->items()->create($item);
            }

            return $prescription;
        });

        return response()->json([
            'message' => 'Prescription created successfully.',
            'prescription' => new PrescriptionResource($prescription->fresh(['patient', 'doctor', 'items.medicine'])),
        ], 201);
    }

    public function show(Prescription $prescription): JsonResponse
    {
        $this->authorize('view', $prescription);

        return response()->json([
            'prescription' => new PrescriptionResource($prescription->load(['patient', 'doctor', 'items.medicine', 'dispensedBy'])),
        ]);
    }

    public function update(UpdatePrescriptionRequest $request, Prescription $prescription): JsonResponse
    {
        DB::transaction(function () use ($request, $prescription) {
            $prescription->update($request->safe()->except('items'));

            if ($request->has('items')) {
                $prescription->items()->delete();
                foreach ($request->validated('items') as $item) {
                    $prescription->items()->create($item);
                }
            }
        });

        return response()->json([
            'message' => 'Prescription updated successfully.',
            'prescription' => new PrescriptionResource($prescription->fresh(['patient', 'doctor', 'items.medicine'])),
        ]);
    }

    public function destroy(Prescription $prescription): JsonResponse
    {
        $this->authorize('delete', $prescription);

        $prescription->delete();

        return response()->json([
            'message' => 'Prescription deleted successfully.',
        ]);
    }

    public function dispense(Request $request, Prescription $prescription): JsonResponse
    {
        $this->authorize('dispense', $prescription);

        if ($prescription->status === Prescription::DISPENSED) {
            return response()->json([
                'message' => 'This prescription has already been dispensed.',
            ], 422);
        }

        DB::transaction(function () use ($request, $prescription) {
            $items = $prescription->items()->with('medicine')->lockForUpdate()->get();

            foreach ($items as $item) {
                if ($item->medicine->quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$item->medicine->medicine_name} (available: {$item->medicine->quantity}, needed: {$item->quantity}).",
                    ]);
                }
            }

            foreach ($items as $item) {
                $item->medicine->decrement('quantity', $item->quantity);
            }

            $prescription->update([
                'status' => Prescription::DISPENSED,
                'dispensed_by' => $request->user()->id,
                'dispensed_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Medicines dispensed successfully.',
            'prescription' => new PrescriptionResource($prescription->fresh(['patient', 'doctor', 'items.medicine', 'dispensedBy'])),
        ]);
    }
}
