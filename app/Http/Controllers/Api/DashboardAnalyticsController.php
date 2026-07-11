<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardAnalyticsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole(Role::ADMIN)) {
            abort(403);
        }

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());

        return response()->json([
            'appointments_by_month' => $this->monthlySeries($months, fn (Carbon $start, Carbon $end) => Appointment::whereBetween('appointment_date', [$start, $end])->count()),
            'patient_registrations_by_month' => $this->monthlySeries($months, fn (Carbon $start, Carbon $end) => Patient::whereBetween('created_at', [$start, $end->copy()->endOfMonth()])->count()),
            'revenue_by_month' => $this->monthlySeries($months, fn (Carbon $start, Carbon $end) => (float) Payment::whereBetween('payment_date', [$start, $end])->sum('amount')),
            'medicine_stock' => Medicine::where('status', 'active')
                ->orderByDesc('quantity')
                ->limit(8)
                ->get(['medicine_name', 'quantity'])
                ->map(fn (Medicine $m) => ['label' => $m->medicine_name, 'value' => $m->quantity]),
        ]);
    }

    private function monthlySeries($months, \Closure $counter): array
    {
        return $months->map(function (Carbon $month) use ($counter) {
            $end = $month->copy()->endOfMonth();

            return [
                'label' => $month->format('M Y'),
                'value' => $counter($month, $end),
            ];
        })->toArray();
    }
}
