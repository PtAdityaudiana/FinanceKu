<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class ReportService
{
    /**
     * Indonesian short month names mapped by month number.
     *
     * @var array<int, string>
     */
    private const array INDONESIAN_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public function __construct(
        private readonly BudgetService $budgetService,
    ) {}

    /**
     * Compile the complete financial report payload for a given user and date range.
     *
     * @return array{
     *     start_date: Carbon,
     *     end_date: Carbon,
     *     period_label: string,
     *     transactions: Collection<int, Transaction>,
     *     summary: array{
     *         total_income: float,
     *         total_expense: float,
     *         net_cashflow: float,
     *         transaction_count: int
     *     },
     *     expense_by_category: list<array{
     *         category_name: string,
     *         transaction_count: int,
     *         total: float,
     *         percentage: float
     *     }>,
     *     budget_comparison: array{
     *         available: bool,
     *         label: string|null,
     *         limit: float,
     *         spent: float,
     *         difference: float,
     *         percentage: float,
     *         status: string,
     *         status_text: string
     *     }
     * }
     */
    public function generateReport(
        User $user,
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
    ): array {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $transactions = Transaction::query()
            ->forUser($user)
            ->with('category')
            ->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalIncome = round((float) $transactions->where('type', 'income')->sum('amount'), 2);
        $totalExpense = round((float) $transactions->where('type', 'expense')->sum('amount'), 2);
        $netCashflow = round($totalIncome - $totalExpense, 2);

        $expenseByCategory = $this->buildExpenseByCategory($transactions, $totalExpense);
        $budgetComparison = $this->buildBudgetComparison($user, $start, $end, $totalExpense);

        return [
            'start_date' => $start,
            'end_date' => $end,
            'period_label' => $this->formatIndonesianDate($start).' s/d '.$this->formatIndonesianDate($end),
            'transactions' => $transactions,
            'summary' => [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_cashflow' => $netCashflow,
                'transaction_count' => $transactions->count(),
            ],
            'expense_by_category' => $expenseByCategory,
            'budget_comparison' => $budgetComparison,
        ];
    }

    /**
     * Generate a standardized export filename including the report date range.
     */
    public function buildFilename(
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
        string $extension,
    ): string {
        $startStr = Carbon::parse($startDate)->format('Y-m-d');
        $endStr = Carbon::parse($endDate)->format('Y-m-d');
        $cleanExtension = ltrim($extension, '.');

        return "FinanceKu-Laporan-{$startStr}_sd_{$endStr}.{$cleanExtension}";
    }

    /**
     * Format a date into Indonesian readable format (e.g., 01 Nov 2026).
     */
    public function formatIndonesianDate(CarbonInterface $date): string
    {
        $month = self::INDONESIAN_MONTHS[$date->month] ?? $date->format('M');

        return sprintf('%02d %s %d', $date->day, $month, $date->year);
    }

    /**
     * Group expense transactions by category with totals and share percentages.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @return list<array{
     *     category_name: string,
     *     transaction_count: int,
     *     total: float,
     *     percentage: float
     * }>
     */
    private function buildExpenseByCategory(Collection $transactions, float $totalExpense): array
    {
        return $transactions
            ->where('type', 'expense')
            ->groupBy('category_id')
            ->map(function (Collection $items) use ($totalExpense): array {
                $total = round((float) $items->sum('amount'), 2);
                $percentage = $totalExpense > 0 ? round(($total / $totalExpense) * 100, 1) : 0.0;

                return [
                    'category_name' => $items->first()?->category?->name ?? 'Tanpa Kategori',
                    'transaction_count' => $items->count(),
                    'total' => $total,
                    'percentage' => $percentage,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * Compare total period expense against the user's most relevant active budget.
     *
     * @return array{
     *     available: bool,
     *     label: string|null,
     *     limit: float,
     *     spent: float,
     *     difference: float,
     *     percentage: float,
     *     status: string,
     *     status_text: string
     * }
     */
    private function buildBudgetComparison(User $user, Carbon $start, Carbon $end, float $totalExpense): array
    {
        $budgets = Budget::query()
            ->forUser($user)
            ->whereIn('period_type', ['daily', 'weekly', 'monthly'])
            ->get()
            ->keyBy('period_type');

        $periodDays = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $monthlyBudget = $budgets->get('monthly');
        $weeklyBudget = $budgets->get('weekly');
        $dailyBudget = $budgets->get('daily');

        $label = null;
        $limit = 0.0;

        if ($periodDays === 1 && $dailyBudget !== null) {
            if ($dailyBudget->is_dynamic && $monthlyBudget !== null && (float) $monthlyBudget->amount > 0) {
                $cycleStartDay = (int) ($monthlyBudget->cycle_start_day ?? 1);
                $expensesForDay = $this->budgetService->getActivePeriodExpenses($user, $start, $cycleStartDay);
                $remainingDays = $this->budgetService->getRemainingDaysInMonth($start, $cycleStartDay);
                $limit = $this->budgetService->calculateDynamicDailyLimit(
                    monthlyBudgetAmount: (float) $monthlyBudget->amount,
                    spentBeforeTodayThisMonth: $expensesForDay['month_before_today'],
                    remainingDaysInMonth: $remainingDays,
                );
                $label = 'Budget Harian (Dinamis)';
            } elseif ((float) $dailyBudget->amount > 0) {
                $limit = (float) $dailyBudget->amount;
                $label = 'Budget Harian';
            }
        } elseif ($periodDays <= 7 && $weeklyBudget !== null && (float) $weeklyBudget->amount > 0) {
            $limit = (float) $weeklyBudget->amount;
            $label = 'Budget Mingguan';
        } elseif ($monthlyBudget !== null && (float) $monthlyBudget->amount > 0) {
            $cycleStartDay = (int) ($monthlyBudget->cycle_start_day ?? 1);
            $monthsCount = $this->countMonthlyPeriods($start, $end, $cycleStartDay);
            $limit = round((float) $monthlyBudget->amount * $monthsCount, 2);
            $label = $monthsCount === 1
                ? 'Budget Bulanan'
                : "Budget Bulanan ({$monthsCount} bulan)";
        } elseif ($weeklyBudget !== null && (float) $weeklyBudget->amount > 0) {
            $limit = (float) $weeklyBudget->amount;
            $label = 'Budget Mingguan';
        } elseif ($dailyBudget !== null && ! $dailyBudget->is_dynamic && (float) $dailyBudget->amount > 0) {
            $limit = (float) $dailyBudget->amount;
            $label = 'Budget Harian';
        }

        if ($label === null) {
            return [
                'available' => false,
                'label' => null,
                'limit' => 0.0,
                'spent' => $totalExpense,
                'difference' => 0.0,
                'percentage' => 0.0,
                'status' => 'none',
                'status_text' => 'Belum ada batas budget yang diatur',
            ];
        }

        $difference = round($limit - $totalExpense, 2);

        if ($totalExpense > $limit) {
            $percentage = $limit > 0 ? round(($totalExpense / $limit) * 100, 1) : 100.0;
            $status = 'exceeded';
            $overFormatted = number_format(abs($difference), 0, ',', '.');
            $statusText = "Melebihi {$label} sebesar Rp{$overFormatted} ({$percentage}%)";
        } elseif ($limit <= 0) {
            $percentage = 100.0;
            $status = 'warning';
            $statusText = "{$label} tersisa Rp0 (100%)";
        } else {
            $percentage = round(($totalExpense / $limit) * 100, 1);
            $status = $percentage >= 75.0 ? 'warning' : 'safe';
            $remainingFormatted = number_format($difference, 0, ',', '.');
            $statusText = "Sisa {$label} Rp{$remainingFormatted} ({$percentage}% terpakai)";
        }

        return [
            'available' => true,
            'label' => $label,
            'limit' => $limit,
            'spent' => $totalExpense,
            'difference' => $difference,
            'percentage' => $percentage,
            'status' => $status,
            'status_text' => $statusText,
        ];
    }

    /**
     * Count how many monthly budget periods a date range spans, respecting custom payday cycles.
     */
    private function countMonthlyPeriods(Carbon $start, Carbon $end, int $cycleStartDay): int
    {
        $firstCycle = $this->budgetService->getMonthlyCycleRange($start, $cycleStartDay);

        if ($end->lte($firstCycle['end']) || $start->isSameMonth($end)) {
            return 1;
        }

        $count = 1;
        $cursor = $start->copy()->startOfDay();
        $targetEnd = $end->copy()->startOfDay();

        while ($cursor->copy()->addMonthsNoOverflow($count)->subDay()->lt($targetEnd)) {
            $count++;
        }

        return $count;
    }
}
