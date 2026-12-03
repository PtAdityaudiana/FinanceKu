<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Hex colors aligned with Category::AVAILABLE_COLORS for the donut chart.
     *
     * @var array<string, string>
     */
    private const array COLOR_HEX_MAP = [
        'orange' => '#f97316',
        'sky' => '#0ea5e9',
        'pink' => '#ec4899',
        'rose' => '#f43f5e',
        'emerald' => '#10b981',
        'amber' => '#f59e0b',
        'indigo' => '#6366f1',
        'teal' => '#14b8a6',
        'violet' => '#8b5cf6',
        'cyan' => '#06b6d4',
        'lime' => '#84cc16',
        'slate' => '#64748b',
    ];

    /**
     * Display the administrator overview dashboard.
     */
    public function index(): View
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $monthStart = Carbon::today()->startOfMonth()->startOfDay();
        $monthEnd = Carbon::today()->endOfMonth()->endOfDay();

        $totalUsers = User::where('role', User::ROLE_USER)->count();
        $activeUsers = User::where('role', User::ROLE_USER)->where('is_active', true)->count();
        $inactiveUsers = $totalUsers - $activeUsers;
        $totalAdmins = User::where('role', User::ROLE_ADMIN)->count();

        $totalCategories = Category::count();
        $activeCategories = Category::where('is_active', true)->count();
        $incomeCategories = Category::where('type', 'income')->count();
        $expenseCategories = Category::where('type', 'expense')->count();

        $totalTransactions = Transaction::count();
        $todayTransactions = Transaction::whereBetween('transaction_date', [$todayStart, $todayEnd])->count();

        $monthlyTotals = Transaction::query()
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
            ")
            ->first();

        $recentUsers = User::query()
            ->withCount('transactions')
            ->latest()
            ->limit(5)
            ->get();

        $usedCategories = Category::query()
            ->has('transactions')
            ->withCount('transactions')
            ->orderByDesc('transactions_count')
            ->ordered()
            ->get();

        $donutSlices = $this->buildCategoryDonutSlices($usedCategories);
        $donutTotal = (int) $usedCategories->sum('transactions_count');

        $recentAuditLogs = AdminAuditLog::query()
            ->with('admin')
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'total_admins' => $totalAdmins,
                'total_categories' => $totalCategories,
                'active_categories' => $activeCategories,
                'income_categories' => $incomeCategories,
                'expense_categories' => $expenseCategories,
                'total_transactions' => $totalTransactions,
                'today_transactions' => $todayTransactions,
                'monthly_income' => (float) ($monthlyTotals?->total_income ?? 0),
                'monthly_expense' => (float) ($monthlyTotals?->total_expense ?? 0),
            ],
            'recentUsers' => $recentUsers,
            'donutSlices' => $donutSlices,
            'donutTotal' => $donutTotal,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }

    /**
     * Build SVG donut chart slice segments for the top 5 categories plus an aggregated "Lainnya" slice.
     *
     * @param  Collection<int, Category>  $usedCategories
     * @return list<array{
     *     name: string,
     *     type_label: string,
     *     is_active: bool,
     *     count: int,
     *     percentage: float,
     *     hex: string,
     *     dash_length: float,
     *     dash_gap: float,
     *     dash_offset: float
     * }>
     */
    private function buildCategoryDonutSlices($usedCategories): array
    {
        $total = (int) $usedCategories->sum('transactions_count');

        if ($total <= 0) {
            return [];
        }

        $topFive = $usedCategories->take(5);
        $othersCount = (int) $usedCategories->slice(5)->sum('transactions_count');

        $rawSlices = [];

        foreach ($topFive as $category) {
            $rawSlices[] = [
                'name' => $category->name,
                'type_label' => $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                'is_active' => (bool) $category->is_active,
                'count' => (int) $category->transactions_count,
                'hex' => $this->resolveCategoryHex($category->color),
            ];
        }

        if ($othersCount > 0) {
            $rawSlices[] = [
                'name' => 'Kategori Lainnya',
                'type_label' => 'Gabungan',
                'is_active' => true,
                'count' => $othersCount,
                'hex' => '#94a3b8',
            ];
        }

        $circumference = 2 * M_PI * 68;
        $offset = 0.0;
        $slices = [];

        foreach ($rawSlices as $slice) {
            $ratio = $slice['count'] / $total;
            $dashLength = round($ratio * $circumference, 2);
            $dashGap = round(max(0.0, $circumference - $dashLength), 2);

            $slices[] = [
                ...$slice,
                'percentage' => round($ratio * 100, 1),
                'dash_length' => $dashLength,
                'dash_gap' => $dashGap,
                'dash_offset' => round(-$offset, 2),
            ];

            $offset += $dashLength;
        }

        return $slices;
    }

    /**
     * Resolve a hex color from a category's Tailwind color utility string.
     */
    private function resolveCategoryHex(?string $tailwindClasses): string
    {
        if (is_string($tailwindClasses)) {
            foreach (self::COLOR_HEX_MAP as $token => $hex) {
                if (str_contains($tailwindClasses, "-{$token}-")) {
                    return $hex;
                }
            }
        }

        return '#6366f1';
    }
}
