<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medicine\StoreMedicineRequest;
use App\Http\Requests\Medicine\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Medicine::class);

        $medicines = Medicine::query()
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($q) use ($search) {
                    $q->where('medicine_name', 'like', "%{$search}%")
                        ->orWhere('medicine_code', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->boolean('low_stock'), fn ($query) => $query->where('quantity', '<=', 20))
            ->orderBy('medicine_name')
            ->paginate($request->integer('per_page', 10));

        return response()->json(MedicineResource::collection($medicines)->response()->getData(true));
    }

    public function store(StoreMedicineRequest $request): JsonResponse
    {
        $medicine = Medicine::create([
            ...$request->validated(),
            'medicine_code' => Medicine::nextCode(),
        ])->fresh();

        return response()->json([
            'message' => 'Medicine added successfully.',
            'medicine' => new MedicineResource($medicine),
        ], 201);
    }

    public function show(Medicine $medicine): JsonResponse
    {
        $this->authorize('view', $medicine);

        return response()->json([
            'medicine' => new MedicineResource($medicine),
        ]);
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine): JsonResponse
    {
        $medicine->update($request->validated());

        return response()->json([
            'message' => 'Medicine updated successfully.',
            'medicine' => new MedicineResource($medicine->fresh()),
        ]);
    }

    public function destroy(Medicine $medicine): JsonResponse
    {
        $this->authorize('delete', $medicine);

        $medicine->delete();

        return response()->json([
            'message' => 'Medicine deleted successfully.',
        ]);
    }
}
