<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\StoreDoctorRequest;
use App\Http\Requests\Doctor\UpdateDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Doctor::class);

        $doctors = Doctor::query()
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($q) use ($search) {
                    $q->where('doctor_name', 'like', "%{$search}%")
                        ->orWhere('doctor_code', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->trim()->isNotEmpty(), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('doctor_name')
            ->paginate($request->integer('per_page', 10));

        return response()->json(DoctorResource::collection($doctors)->response()->getData(true));
    }

    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $doctor = Doctor::create([
            ...$request->validated(),
            'doctor_code' => Doctor::nextCode(),
        ])->fresh();

        return response()->json([
            'message' => 'Doctor created successfully.',
            'doctor' => new DoctorResource($doctor),
        ], 201);
    }

    public function show(Doctor $doctor): JsonResponse
    {
        $this->authorize('view', $doctor);

        return response()->json([
            'doctor' => new DoctorResource($doctor),
        ]);
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): JsonResponse
    {
        $doctor->update($request->validated());

        return response()->json([
            'message' => 'Doctor updated successfully.',
            'doctor' => new DoctorResource($doctor->fresh()),
        ]);
    }

    public function destroy(Doctor $doctor): JsonResponse
    {
        $this->authorize('delete', $doctor);

        $doctor->delete();

        return response()->json([
            'message' => 'Doctor deleted successfully.',
        ]);
    }
}
