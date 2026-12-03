<?php

namespace App\Http\Controllers;

use App\Services\BudgetService;
use App\Services\FinanceSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FinanceSummaryService $summaryService,
        private readonly BudgetService $budgetService,
    ) {}

    /**
     * Display the mobile-first personal finance summary dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $summary = $this->summaryService->getDashboardSummary($user);
        $budgetOverview = $this->budgetService->getBudgetOverview($user);

        return view('dashboard', [
            'user' => $user,
            'netBalance' => $summary['net_balance'],
            'comparison' => $summary['comparison'],
            'recentTransactions' => $summary['recent_transactions'],
            'visibleStreak' => $summary['visible_streak'],
            'budgetOverview' => $budgetOverview,
        ]);
    }
}
