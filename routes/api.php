<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardAnalyticsController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\MedicineController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TreatmentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::apiResource('doctors', DoctorController::class);
    Route::apiResource('patients', PatientController::class);
    Route::get('/patients/{patient}/medical-record', [MedicalRecordController::class, 'show']);

    Route::apiResource('appointments', AppointmentController::class);
    Route::post('/appointments/{appointment}/approve', [AppointmentController::class, 'approve']);
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);
    Route::post('/appointments/{appointment}/complete', [AppointmentController::class, 'complete']);
    Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn']);

    Route::apiResource('treatments', TreatmentController::class);

    Route::apiResource('medicines', MedicineController::class);

    Route::apiResource('prescriptions', PrescriptionController::class);
    Route::post('/prescriptions/{prescription}/dispense', [PrescriptionController::class, 'dispense']);

    Route::get('/invoices/summary', [InvoiceController::class, 'summary']);
    Route::apiResource('invoices', InvoiceController::class);
    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store']);
    Route::delete('/invoices/{invoice}/payments/{payment}', [PaymentController::class, 'destroy']);

    Route::get('/dashboard/analytics', [DashboardAnalyticsController::class, 'index']);
    Route::get('/reports/{type}', [ReportController::class, 'show']);
});
