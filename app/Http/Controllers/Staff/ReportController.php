<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ReportRangeRequest;
use App\Services\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports page (reports.view) and CSV export of each table (reports.export).
 */
class ReportController extends Controller
{
    public function index(ReportRangeRequest $request, ReportService $reports): View
    {
        $from = $request->from();
        $to = $request->to();

        $tables = [];
        foreach (ReportService::TABLES as $name) {
            $tables[$name] = $reports->table($name, $from, $to);
        }

        return view('staff.reports.index', [
            'from' => $from,
            'to' => $to,
            'tables' => $tables,
        ]);
    }

    /**
     * One table as a CSV file, for the same date range as the page.
     */
    public function export(ReportRangeRequest $request, string $table, ReportService $reports): StreamedResponse
    {
        abort_unless(in_array($table, ReportService::TABLES, true), 404);
        $this->authorize('reports.export');

        $from = $request->from();
        $to = $request->to();
        $data = $reports->table($table, $from, $to);
        $filename = sprintf('%s_%s_%s.csv', $table, $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_values($data['columns']), escape: '');
            foreach ($data['rows'] as $row) {
                fputcsv($out, array_values($row), escape: '');
            }
            if ($data['footer'] !== null) {
                fputcsv($out, array_values($data['footer']), escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
