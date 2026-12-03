<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Http\Requests\Report\ReportFilterRequest;
use App\Models\Budget;
use App\Services\BudgetService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly BudgetService $budgetService,
    ) {}

    /**
     * Display the financial report preview and export page.
     */
    public function index(ReportFilterRequest $request): View
    {
        $user = $request->user();
        [$startDate, $endDate] = $request->dateRange();
        $report = $this->reportService->generateReport($user, $startDate, $endDate);

        $today = Carbon::today();
        $presets = [
            'this_week' => [
                'start' => $today->copy()->startOfWeek()->toDateString(),
                'end' => $today->copy()->endOfWeek()->toDateString(),
            ],
            'this_month' => [
                'start' => $today->copy()->startOfMonth()->toDateString(),
                'end' => $today->copy()->endOfMonth()->toDateString(),
            ],
            'last_month' => [
                'start' => $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                'end' => $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
        ];

        $monthlyBudget = Budget::forUser($user)->where('period_type', 'monthly')->first();
        $customCycleLabel = null;

        if ($monthlyBudget !== null && (int) $monthlyBudget->cycle_start_day > 1) {
            $cycle = $this->budgetService->getMonthlyCycleRange($today, (int) $monthlyBudget->cycle_start_day);
            $presets['current_cycle'] = [
                'start' => $cycle['start']->toDateString(),
                'end' => $cycle['end']->toDateString(),
            ];
            $customCycleLabel = $cycle['label'];
        }

        $activePreset = 'custom';

        foreach ($presets as $key => $range) {
            if ($startDate->toDateString() === $range['start'] && $endDate->toDateString() === $range['end']) {
                $activePreset = $key;
                break;
            }
        }

        return view('reports.index', [
            'report' => $report,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'presets' => $presets,
            'activePreset' => $activePreset,
            'customCycleLabel' => $customCycleLabel,
        ]);
    }

    /**
     * Download the financial report as a print-ready PDF file.
     */
    public function exportPdf(ReportFilterRequest $request): Response|RedirectResponse
    {
        $user = $request->user();
        [$startDate, $endDate] = $request->dateRange();
        $report = $this->reportService->generateReport($user, $startDate, $endDate);

        if ($report['summary']['transaction_count'] === 0) {
            return $this->redirectEmptyReport($startDate, $endDate);
        }

        $filename = $this->reportService->buildFilename($startDate, $endDate, 'pdf');

        return Pdf::loadView('reports.pdf', [
            'report' => $report,
            'user' => $user,
            'printedAt' => $this->reportService->formatIndonesianDate(Carbon::now()).' '.Carbon::now()->format('H:i'),
        ])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * Download transactions in the selected period as an Excel (.xlsx) file.
     */
    public function exportExcel(ReportFilterRequest $request): BinaryFileResponse|RedirectResponse
    {
        [$startDate, $endDate] = $request->dateRange();
        $report = $this->reportService->generateReport($request->user(), $startDate, $endDate);

        if ($report['summary']['transaction_count'] === 0) {
            return $this->redirectEmptyReport($startDate, $endDate);
        }

        $filename = $this->reportService->buildFilename($startDate, $endDate, 'xlsx');

        return Excel::download(
            new TransactionsExport($report['transactions']),
            $filename,
            ExcelWriter::XLSX,
        );
    }

    /**
     * Download transactions in the selected period as a CSV (.csv) file.
     */
    public function exportCsv(ReportFilterRequest $request): BinaryFileResponse|RedirectResponse
    {
        [$startDate, $endDate] = $request->dateRange();
        $report = $this->reportService->generateReport($request->user(), $startDate, $endDate);

        if ($report['summary']['transaction_count'] === 0) {
            return $this->redirectEmptyReport($startDate, $endDate);
        }

        $filename = $this->reportService->buildFilename($startDate, $endDate, 'csv');

        return Excel::download(
            new TransactionsExport($report['transactions']),
            $filename,
            ExcelWriter::CSV,
        );
    }

    /**
     * Redirect back to the reports page with a friendly message when no data exists to export.
     */
    private function redirectEmptyReport(Carbon $startDate, Carbon $endDate): RedirectResponse
    {
        return redirect()
            ->route('reports.index', [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ])
            ->with('error', 'Tidak ada transaksi pada periode tersebut untuk diekspor.');
    }
}
