<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class BudgetService
{
    /**
     * Human-readable labels for each budget period type.
     *
     * @var array<string, string>
     */
    private const array PERIOD_LABELS = [
        'daily' => 'Hari Ini',
        'weekly' => 'Minggu Ini',
        'monthly' => 'Bulan Ini',
    ];

    /**
     * Phrase fragments used when building exceeded budget alerts.
     *
     * @var array<string, string>
     */
    private const array ALERT_PHRASES = [
        'daily' => 'hari ini',
        'weekly' => 'minggu ini',
        'monthly' => 'bulan ini',
    ];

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

    /**
     * Build the full budget tracking overview for active periods of the given user.
     *
     * @return array{
     *     has_any_budget: bool,
     *     items: array<string, array{
     *         period_type: string,
     *         label: string,
     *         period_range_label: string|null,
     *         limit: float,
     *         spent: float,
     *         remaining: float,
     *         over_amount: float,
     *         percentage: float,
     *         progress_percentage: float,
     *         status: string,
     *         is_dynamic: bool
     *     }>,
     *     exceeded_alerts: list<string>,
     *     dynamic_context: array{
     *         spent_before_today: float,
     *         remaining_days_in_month: int,
     *         today_expense: float,
     *         cycle_start_day: int,
     *         cycle_label: string,
     *         cycle_start: string,
     *         cycle_end: string
     *     }
     * }
     */
    public function getBudgetOverview(User $user, ?CarbonInterface $referenceDate = null): array
    {
        $today = ($referenceDate ? Carbon::instance($referenceDate) : Carbon::today())->startOfDay();

        $budgets = Budget::query()
            ->forUser($user)
            ->whereIn('period_type', ['daily', 'weekly', 'monthly'])
            ->get()
            ->keyBy('period_type');

        $monthlyBudget = $budgets->get('monthly');
        $weeklyBudget = $budgets->get('weekly');
        $dailyBudget = $budgets->get('daily');

        $cycleStartDay = $this->normalizeCycleStartDay((int) ($monthlyBudget?->cycle_start_day ?? 1));
        $monthlyCycle = $this->getMonthlyCycleRange($today, $cycleStartDay);
        $expenses = $this->getActivePeriodExpenses($user, $today, $cycleStartDay);
        $remainingDays = $this->getRemainingDaysInMonth($today, $cycleStartDay);

        $items = [];

        if ($dailyBudget !== null) {
            if ($dailyBudget->is_dynamic) {
                if ($monthlyBudget !== null && (float) $monthlyBudget->amount > 0) {
                    $dynamicLimit = $this->calculateDynamicDailyLimit(
                        monthlyBudgetAmount: (float) $monthlyBudget->amount,
                        spentBeforeTodayThisMonth: $expenses['month_before_today'],
                        remainingDaysInMonth: $remainingDays,
                    );

                    $items['daily'] = $this->buildPeriodStatus(
                        periodType: 'daily',
                        limit: $dynamicLimit,
                        spent: $expenses['today'],
                        isDynamic: true,
                    );
                }
            } elseif ((float) $dailyBudget->amount > 0) {
                $items['daily'] = $this->buildPeriodStatus(
                    periodType: 'daily',
                    limit: (float) $dailyBudget->amount,
                    spent: $expenses['today'],
                    isDynamic: false,
                );
            }
        }

        if ($weeklyBudget !== null && (float) $weeklyBudget->amount > 0) {
            $items['weekly'] = $this->buildPeriodStatus(
                periodType: 'weekly',
                limit: (float) $weeklyBudget->amount,
                spent: $expenses['week'],
                isDynamic: false,
            );
        }

        if ($monthlyBudget !== null && (float) $monthlyBudget->amount > 0) {
            $items['monthly'] = $this->buildPeriodStatus(
                periodType: 'monthly',
                limit: (float) $monthlyBudget->amount,
                spent: $expenses['month'],
                isDynamic: false,
                periodRangeLabel: $monthlyCycle['label'],
            );
        }

        $exceededAlerts = [];

        foreach ($items as $item) {
            if ($item['status'] === 'exceeded') {
                $phrase = self::ALERT_PHRASES[$item['period_type']];
                $formattedOver = number_format($item['over_amount'], 0, ',', '.');
                $exceededAlerts[] = "Pengeluaran {$phrase} sudah melebihi batas Rp{$formattedOver}";
            }
        }

        return [
            'has_any_budget' => count($items) > 0,
            'items' => $items,
            'exceeded_alerts' => $exceededAlerts,
            'dynamic_context' => [
                'spent_before_today' => $expenses['month_before_today'],
                'remaining_days_in_month' => $remainingDays,
                'today_expense' => $expenses['today'],
                'cycle_start_day' => $cycleStartDay,
                'cycle_label' => $monthlyCycle['label'],
                'cycle_start' => $monthlyCycle['start']->toDateString(),
                'cycle_end' => $monthlyCycle['end']->toDateString(),
            ],
        ];
    }

    /**
     * Resolve the active monthly budget cycle start and end timestamps for a given cycle start day (1-31).
     *
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    public function getMonthlyCycleRange(?CarbonInterface $referenceDate = null, int $cycleStartDay = 1): array
    {
        $today = ($referenceDate ? Carbon::instance($referenceDate) : Carbon::today())->startOfDay();
        $day = $this->normalizeCycleStartDay($cycleStartDay);

        if ($day === 1) {
            $start = $today->copy()->startOfMonth()->startOfDay();
            $end = $today->copy()->endOfMonth()->endOfDay();
        } else {
            $currentMonthStartDay = min($day, $today->daysInMonth);

            if ($today->day >= $currentMonthStartDay) {
                $start = $today->copy()->setDay($currentMonthStartDay)->startOfDay();
                $nextMonth = $today->copy()->startOfMonth()->addMonthNoOverflow();
                $nextStart = $nextMonth->copy()->setDay(min($day, $nextMonth->daysInMonth))->startOfDay();
                $end = $nextStart->copy()->subDay()->endOfDay();
            } else {
                $prevMonth = $today->copy()->startOfMonth()->subMonthNoOverflow();
                $start = $prevMonth->copy()->setDay(min($day, $prevMonth->daysInMonth))->startOfDay();
                $nextStart = $today->copy()->setDay($currentMonthStartDay)->startOfDay();
                $end = $nextStart->copy()->subDay()->endOfDay();
            }
        }

        return [
            'start' => $start,
            'end' => $end,
            'label' => $this->formatCycleLabel($start, $end),
        ];
    }

    /**
     * Calculate expense totals for today, current week, current monthly cycle, and cycle-to-date before today.
     *
     * @return array{
     *     today: float,
     *     week: float,
     *     month: float,
     *     month_before_today: float
     * }
     */
    public function getActivePeriodExpenses(User $user, ?CarbonInterface $referenceDate = null, int $cycleStartDay = 1): array
    {
        $today = ($referenceDate ? Carbon::instance($referenceDate) : Carbon::today())->startOfDay();
        $monthlyCycle = $this->getMonthlyCycleRange($today, $cycleStartDay);

        return [
            'today' => $this->sumExpensesBetween($user, $today->copy()->startOfDay(), $today->copy()->endOfDay()),
            'week' => $this->sumExpensesBetween($user, $today->copy()->startOfWeek(), $today->copy()->endOfWeek()),
            'month' => $this->sumExpensesBetween($user, $monthlyCycle['start'], $monthlyCycle['end']),
            'month_before_today' => $this->sumExpensesBefore($user, $monthlyCycle['start'], $today->copy()->startOfDay()),
        ];
    }

    /**
     * Calculate the remaining inclusive days from today through the end of the active monthly cycle (minimum 1).
     */
    public function getRemainingDaysInMonth(?CarbonInterface $referenceDate = null, int $cycleStartDay = 1): int
    {
        $today = ($referenceDate ? Carbon::instance($referenceDate) : Carbon::today())->startOfDay();
        $monthlyCycle = $this->getMonthlyCycleRange($today, $cycleStartDay);

        return max(1, (int) $today->diffInDays($monthlyCycle['end']->copy()->startOfDay()) + 1);
    }

    /**
     * Calculate the safe starting daily budget allowance in dynamic mode.
     */
    public function calculateDynamicDailyLimit(
        float $monthlyBudgetAmount,
        float $spentBeforeTodayThisMonth,
        int $remainingDaysInMonth,
    ): float {
        $safeDays = max(1, $remainingDaysInMonth);
        $remainingMonthlyBeforeToday = $monthlyBudgetAmount - $spentBeforeTodayThisMonth;

        return round(max(0.0, $remainingMonthlyBeforeToday / $safeDays), 2);
    }

    /**
     * Build usage metrics, percentage, and status color key for a single budget period.
     *
     * @return array{
     *     period_type: string,
     *     label: string,
     *     period_range_label: string|null,
     *     limit: float,
     *     spent: float,
     *     remaining: float,
     *     over_amount: float,
     *     percentage: float,
     *     progress_percentage: float,
     *     status: string,
     *     is_dynamic: bool
     * }
     */
    private function buildPeriodStatus(
        string $periodType,
        float $limit,
        float $spent,
        bool $isDynamic,
        ?string $periodRangeLabel = null,
    ): array {
        $remaining = round($limit - $spent, 2);
        $overAmount = $spent > $limit ? round($spent - $limit, 2) : 0.0;

        if ($spent > $limit) {
            $percentage = $limit > 0 ? round(($spent / $limit) * 100, 1) : 100.0;
            $status = 'exceeded';
        } elseif ($limit <= 0) {
            $percentage = 100.0;
            $status = 'warning';
        } else {
            $percentage = round(($spent / $limit) * 100, 1);
            $status = $percentage >= 75.0 ? 'warning' : 'safe';
        }

        return [
            'period_type' => $periodType,
            'label' => self::PERIOD_LABELS[$periodType],
            'period_range_label' => $periodRangeLabel,
            'limit' => round($limit, 2),
            'spent' => round($spent, 2),
            'remaining' => $remaining,
            'over_amount' => $overAmount,
            'percentage' => $percentage,
            'progress_percentage' => min(100.0, max(0.0, $percentage)),
            'status' => $status,
            'is_dynamic' => $isDynamic,
        ];
    }

    /**
     * Clamp cycle start day between 1 and 31.
     */
    private function normalizeCycleStartDay(int $cycleStartDay): int
    {
        return max(1, min(31, $cycleStartDay));
    }

    /**
     * Format a monthly cycle range into a concise Indonesian label.
     */
    private function formatCycleLabel(CarbonInterface $start, CarbonInterface $end): string
    {
        $startMonth = self::INDONESIAN_MONTHS[$start->month] ?? $start->format('M');
        $endMonth = self::INDONESIAN_MONTHS[$end->month] ?? $end->format('M');

        if ($start->year !== $end->year) {
            return sprintf('%d %s %d – %d %s %d', $start->day, $startMonth, $start->year, $end->day, $endMonth, $end->year);
        }

        return sprintf('%d %s – %d %s', $start->day, $startMonth, $end->day, $endMonth);
    }

    /**
     * Sum expense transactions inclusively between two timestamps for a specific user.
     */
    private function sumExpensesBetween(User $user, CarbonInterface $start, CarbonInterface $end): float
    {
        return (float) Transaction::query()
            ->forUser($user)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');
    }

    /**
     * Sum expense transactions from $start (inclusive) up to $before (exclusive) for a specific user.
     */
    private function sumExpensesBefore(User $user, CarbonInterface $start, CarbonInterface $before): float
    {
        return (float) Transaction::query()
            ->forUser($user)
            ->where('type', 'expense')
            ->where('transaction_date', '>=', $start)
            ->where('transaction_date', '<', $before)
            ->sum('amount');
    }
}
