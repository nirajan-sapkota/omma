<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\Excel\ExcelExportService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportExportController extends Controller
{
    public function export(Request $request, ReportService $reports, ExcelExportService $excel, AuditLogger $audit)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ReportService::TYPES))],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:160'],
        ]);

        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to']);

        $report = $reports->build($data['type'], $from, $to, $data['search'] ?? null);
        $sheets = $reports->exportSheets($report);

        $filename = str_replace(' ', '-', strtolower($report['title'])).'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';
        $path = $excel->report(pathinfo($filename, PATHINFO_FILENAME), $report['title'], $sheets);

        $audit->log('report.exported', 'reports', 'Exported '.$report['title'], [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'rows' => count($report['rows']),
        ]);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
