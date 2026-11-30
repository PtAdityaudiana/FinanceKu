<?php

namespace App\Http\Controllers;

use App\Http\Requests\Budget\SaveBudgetRequest;
use App\Models\Budget;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BudgetController extends Controller
{
    /**
     * Indonesian labels for flash messages when resetting a budget period.
     *
     * @var array<string, string>
     */
    private const array PERIOD_LABELS = [
        'daily' => 'Harian',
        'weekly' => 'Mingguan',
        'monthly' => 'Bulanan',
    ];

    public function __construct(
        private readonly BudgetService $budgetService,
    ) {}

    /**
     * Display the mobile-first budget settings page.
     */
    public function index(): View
    {
        $budgets = Budget::query()
            ->whereIn('period_type', ['daily', 'weekly', 'monthly'])
            ->get()
            ->keyBy('period_type');

        $overview = $this->budgetService->getBudgetOverview();

        return view('budgets.index', [
            'monthlyBudget' => $budgets->get('monthly'),
            'weeklyBudget' => $budgets->get('weekly'),
            'dailyBudget' => $budgets->get('daily'),
            'overview' => $overview,
        ]);
    }

    /**
     * Store or update budget limits for monthly, weekly, and daily periods.
     */
    public function store(SaveBudgetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $today = Carbon::today();
        $isDynamicDaily = (bool) ($validated['is_dynamic_daily'] ?? false);
        $cycleStartDay = (int) ($validated['cycle_start_day'] ?? 1);

        DB::transaction(function () use ($validated, $today, $isDynamicDaily, $cycleStartDay): void {
            if (isset($validated['monthly_amount'])) {
                $monthlyCycle = $this->budgetService->getMonthlyCycleRange($today, $cycleStartDay);

                Budget::updateOrCreate(
                    ['period_type' => 'monthly'],
                    [
                        'amount' => $validated['monthly_amount'],
                        'is_dynamic' => false,
                        'cycle_start_day' => $cycleStartDay,
                        'start_date' => $monthlyCycle['start']->toDateString(),
                        'end_date' => $monthlyCycle['end']->toDateString(),
                    ],
                );
            } else {
                Budget::where('period_type', 'monthly')->delete();
            }

            if (isset($validated['weekly_amount'])) {
                Budget::updateOrCreate(
                    ['period_type' => 'weekly'],
                    [
                        'amount' => $validated['weekly_amount'],
                        'is_dynamic' => false,
                        'cycle_start_day' => 1,
                        'start_date' => $today->copy()->startOfWeek()->toDateString(),
                        'end_date' => $today->copy()->endOfWeek()->toDateString(),
                    ],
                );
            } else {
                Budget::where('period_type', 'weekly')->delete();
            }

            if ($isDynamicDaily) {
                Budget::updateOrCreate(
                    ['period_type' => 'daily'],
                    [
                        'amount' => 0,
                        'is_dynamic' => true,
                        'cycle_start_day' => 1,
                        'start_date' => $today->toDateString(),
                        'end_date' => $today->toDateString(),
                    ],
                );
            } elseif (isset($validated['daily_amount'])) {
                Budget::updateOrCreate(
                    ['period_type' => 'daily'],
                    [
                        'amount' => $validated['daily_amount'],
                        'is_dynamic' => false,
                        'cycle_start_day' => 1,
                        'start_date' => $today->toDateString(),
                        'end_date' => $today->toDateString(),
                    ],
                );
            } else {
                Budget::where('period_type', 'daily')->delete();
            }
        });

        return redirect()
            ->route('budgets.index')
            ->with('success', 'Pengaturan budget berhasil disimpan.');
    }

    /**
     * Remove a specific budget period limit.
     */
    public function destroy(string $periodType): RedirectResponse
    {
        DB::transaction(function () use ($periodType): void {
            Budget::where('period_type', $periodType)->delete();

            if ($periodType === 'monthly') {
                Budget::where('period_type', 'daily')
                    ->where('is_dynamic', true)
                    ->delete();
            }
        });

        $label = self::PERIOD_LABELS[$periodType] ?? ucfirst($periodType);

        return redirect()
            ->route('budgets.index')
            ->with('success', "Batas budget {$label} berhasil dihapus.");
    }
}
