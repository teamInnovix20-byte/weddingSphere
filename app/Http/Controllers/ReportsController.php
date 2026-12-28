<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/*
|--------------------------------------------------------------------------
| Reports (database-backed, core only)
|--------------------------------------------------------------------------
| Seven read-only report pages built from the signed-in user's own
| wedding, budget, bookings, vendors and guests. Downloads are CSV
| streams generated locally — no external service is involved.
*/
class ReportsController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function overview(Request $request): View
    {
        return view('reports.overview', $this->reports->overview($this->user($request)));
    }

    public function weddingSummary(Request $request): View
    {
        return view('reports.wedding-summary', $this->reports->weddingSummary($this->user($request)));
    }

    public function bookings(Request $request): View
    {
        return view('reports.bookings', $this->reports->bookings($this->user($request)));
    }

    public function budget(Request $request): View
    {
        return view('reports.budget', $this->reports->budget($this->user($request)));
    }

    public function vendorPerformance(Request $request): View
    {
        return view('reports.vendor-performance', $this->reports->vendorPerformance($this->user($request)));
    }

    public function venueSearch(Request $request): View
    {
        return view('reports.venue-search', $this->reports->venueSearch($this->user($request)));
    }

    public function guests(Request $request): View
    {
        return view('reports.guests', $this->reports->guests($this->user($request)));
    }

    /**
     * Stream a CSV download for one whitelisted report type.
     */
    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(in_array($report, ReportService::TYPES, true), 404);

        $data = $this->reports->exportData($report, $this->user($request));
        $headers = $data['headers'];
        $rows = $data['rows'];
        $filename = $data['filename'];

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            foreach (array_merge([$headers], $rows) as $row) {
                fputcsv($out, array_map(fn ($cell): string => $this->csvCell($cell), $row));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function user(Request $request): \App\Models\User
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        return $user;
    }

    /**
     * Neutralise spreadsheet formula injection in user-entered text.
     */
    private function csvCell(mixed $cell): string
    {
        $value = is_bool($cell) ? ($cell ? '1' : '0') : (string) ($cell ?? '');

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
