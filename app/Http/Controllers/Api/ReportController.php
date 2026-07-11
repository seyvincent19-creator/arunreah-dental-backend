<?php

namespace App\Http\Controllers\Api;

use App\Exports\GenericTableExport;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Policies\ReportPolicy;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports, private readonly ReportPolicy $policy)
    {
    }

    public function show(Request $request, string $type)
    {
        if (! in_array($type, ReportService::TYPES, true)) {
            abort(404);
        }

        if (! $this->policy->view($request->user(), $type)) {
            abort(403);
        }

        $filters = $request->only(['date_from', 'date_to', 'group_by', 'doctor_id', 'status', 'low_stock']);

        if ($request->user()->hasRole(Role::DOCTOR)) {
            $filters['doctor_id'] = $request->user()->doctor?->id ?? 0;
        }

        $report = $this->reports->build($type, $filters);

        return match ($request->string('export')->toString()) {
            'pdf' => $this->exportPdf($report),
            'excel' => $this->exportExcel($report),
            default => response()->json($report),
        };
    }

    private function exportPdf(array $report)
    {
        $pdf = Pdf::loadView('reports.table', $report);

        return $pdf->download($this->fileName($report['title'], 'pdf'));
    }

    private function exportExcel(array $report)
    {
        return Excel::download(
            new GenericTableExport($report['title'], $report['columns'], $report['rows']),
            $this->fileName($report['title'], 'xlsx'),
        );
    }

    private function fileName(string $title, string $extension): string
    {
        $slug = str()->slug($title);

        return "{$slug}-".now()->format('Ymd_His').".{$extension}";
    }
}
