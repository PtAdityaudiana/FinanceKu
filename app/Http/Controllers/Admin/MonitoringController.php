<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    /**
     * Display read-only global financial statistics and cross-user transaction activity.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'type' => ['nullable', 'in:all,income,expense'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $today = Carbon::today();
        $defaultStart = $today->copy()->startOfMonth()->toDateString();
        $defaultEnd = $today->copy()->endOfMonth()->toDateString();

        $filters = [
            'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
            'type' => $validated['type'] ?? 'all',
            'start_date' => $validated['start_date'] ?? $defaultStart,
            'end_date' => $validated['end_date'] ?? $defaultEnd,
        ];

        $startAt = Carbon::parse($filters['start_date'])->startOfDay();
        $endAt = Carbon::parse($filters['end_date'])->endOfDay();

        $baseQuery = Transaction::query()
            ->whereBetween('transaction_date', [$startAt, $endAt])
            ->when(
                $filters['user_id'] !== null,
                fn ($q) => $q->where('user_id', $filters['user_id']),
            )
            ->when(
                in_array($filters['type'], ['income', 'expense'], true),
                fn ($q) => $q->where('type', $filters['type']),
            );

        $aggregate = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as transaction_count,
                COUNT(DISTINCT user_id) as active_users_count,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
            ")
            ->first();

        $totalIncome = (float) ($aggregate?->total_income ?? 0);
        $totalExpense = (float) ($aggregate?->total_expense ?? 0);

        $perUserStats = Transaction::query()
            ->whereBetween('transaction_date', [$startAt, $endAt])
            ->when(
                $filters['user_id'] !== null,
                fn ($q) => $q->where('user_id', $filters['user_id']),
            )
            ->selectRaw("
                user_id,
                COUNT(*) as transaction_count,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
            ")
            ->groupBy('user_id')
            ->orderByDesc('transaction_count')
            ->get();

        $userMap = User::query()
            ->whereIn('id', $perUserStats->pluck('user_id')->filter()->all())
            ->get()
            ->keyBy('id');

        $transactions = (clone $baseQuery)
            ->with(['user:id,name,email', 'category:id,name,icon,color'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $regularUsers = User::query()
            ->where('role', User::ROLE_USER)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.monitoring.index', [
            'filters' => $filters,
            'summary' => [
                'transaction_count' => (int) ($aggregate?->transaction_count ?? 0),
                'active_users_count' => (int) ($aggregate?->active_users_count ?? 0),
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_cashflow' => $totalIncome - $totalExpense,
            ],
            'perUserStats' => $perUserStats,
            'userMap' => $userMap,
            'transactions' => $transactions,
            'regularUsers' => $regularUsers,
        ]);
    }
}
