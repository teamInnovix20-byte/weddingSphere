<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use App\Services\AdminFinanceService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Analytics & Intelligence controller.
 *
 * All figures come from AdminAnalyticsService authoritative queries. The page
 * opts into the shared `data-admin-async` progressive-enhancement loader while
 * remaining fully server-rendered (including the SVG trend chart) with ordinary
 * GET fallback for direct URL access and browsers without JavaScript.
 */
class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AdminAnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->analytics->build(
            $this->stringQuery($request, 'period'),
            $this->stringQuery($request, 'province'),
            $this->stringQuery($request, 'sort'),
            $this->stringQuery($request, 'dir'),
            $this->stringQuery($request, 'district'),
        );

        return view('admin.analytics', $data);
    }

    /**
     * Stream the currently filtered 22-category performance matrix as CSV.
     */
    public function export(Request $request, AuditLogger $auditLogger): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $data = $this->analytics->build(
            $this->stringQuery($request, 'period'),
            $this->stringQuery($request, 'province'),
            $this->stringQuery($request, 'sort'),
            $this->stringQuery($request, 'dir'),
            $this->stringQuery($request, 'district'),
        );

        $filters = $data['filters'];
        $rowCount = (int) $data['matrix']['count'];

        $auditLogger->record([
            'domain' => 'cfg',
            'severity' => 'info',
            'action' => 'analytics.exported',
            'title' => 'Analytics category matrix CSV exported',
            'summary' => sprintf(
                'Exported %d category row(s) for %s · %s.',
                $rowCount,
                $filters['period_label'],
                $filters['scope_label'],
            ),
            'subject_type' => Booking::class,
            'subject_id' => null,
            'subject_label' => 'Analytics Category Matrix Export',
            'metadata' => [
                'row_count' => $rowCount,
                'period' => $filters['period'],
                'province' => $filters['province'],
                'district' => $filters['district'],
                'sort' => $filters['sort'],
                'dir' => $filters['dir'],
            ],
        ], $actor);

        $generatedAt = now()->timezone('Asia/Colombo')->format('Y-m-d H:i:s T');
        $regionSlug = $filters['district'] !== null
            ? $filters['province'].'-'.$filters['district']
            : $filters['province'];
        $filename = sprintf(
            'weddingsphere-analytics-%s-%s-%s.csv',
            $filters['period'],
            $regionSlug,
            now()->format('Ymd-His'),
        );

        $headers = [
            'Period',
            'Province',
            'Category',
            'Booking Value (LKR)',
            'Booking Count',
            'Market Share (%)',
            'Active Vendors',
            'Average Booking Value (LKR)',
            'Platform Fees (LKR)',
            'Period Growth (%)',
            'Generated At (Asia/Colombo)',
        ];

        return response()->streamDownload(function () use ($data, $filters, $generatedAt, $headers): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($data['matrix']['rows'] as $row) {
                $line = [
                    $filters['period_label'],
                    $filters['scope_label'],
                    $row['name'],
                    number_format((float) $row['value'], 2, '.', ''),
                    (string) $row['bookings'],
                    $row['share'] === null ? '' : number_format((float) $row['share'], 1, '.', ''),
                    (string) $row['vendors'],
                    $row['avg'] === null ? '' : number_format((float) $row['avg'], 2, '.', ''),
                    $row['fees'] === null ? '' : number_format((float) $row['fees'], 2, '.', ''),
                    $row['growth'] === null ? '' : number_format((float) $row['growth'], 1, '.', ''),
                    $generatedAt,
                ];

                fputcsv(
                    $handle,
                    array_map(static fn (mixed $value): string => AdminFinanceService::csvSafe($value), $line),
                    ',',
                    '"',
                    '',
                );
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    private function stringQuery(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : null;
    }
}
