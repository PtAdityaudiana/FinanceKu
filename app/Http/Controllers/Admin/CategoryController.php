<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly AdminAuditService $auditService,
    ) {}

    /**
     * Display a listing of master categories with filters.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'in:all,income,expense'],
            'status' => ['nullable', 'in:all,active,inactive'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'type' => $validated['type'] ?? 'all',
            'status' => $validated['status'] ?? 'all',
        ];

        $categories = Category::query()
            ->withCount('transactions')
            ->when(
                $filters['search'] !== '',
                fn ($q) => $q->where('name', 'like', '%'.$filters['search'].'%'),
            )
            ->when(
                in_array($filters['type'], ['income', 'expense'], true),
                fn ($q) => $q->where('type', $filters['type']),
            )
            ->when(
                $filters['status'] === 'active',
                fn ($q) => $q->where('is_active', true),
            )
            ->when(
                $filters['status'] === 'inactive',
                fn ($q) => $q->where('is_active', false),
            )
            ->orderBy('type')
            ->ordered()
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
            'filters' => $filters,
            'totalActive' => Category::where('is_active', true)->count(),
            'totalInactive' => Category::where('is_active', false)->count(),
        ]);
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        $nextOrder = ((int) Category::max('sort_order')) + 1;

        return view('admin.categories.create', [
            'availableIcons' => Category::AVAILABLE_ICONS,
            'availableColors' => Category::AVAILABLE_COLORS,
            'nextOrder' => $nextOrder,
        ]);
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        $this->auditService->record(
            admin: $request->user(),
            action: 'category.created',
            targetType: 'category',
            targetId: $category->id,
            targetLabel: "{$category->name} ({$category->type})",
            details: [
                'type' => $category->type,
                'icon' => $category->icon,
                'color' => $category->color,
                'is_active' => $category->is_active,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing an existing category.
     */
    public function edit(Category $category): View
    {
        $category->loadCount('transactions');

        return view('admin.categories.edit', [
            'category' => $category,
            'availableIcons' => Category::AVAILABLE_ICONS,
            'availableColors' => Category::AVAILABLE_COLORS,
        ]);
    }

    /**
     * Update an existing category in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $before = $category->only(['name', 'type', 'icon', 'color', 'sort_order', 'is_active']);
        $category->update($request->validated());

        $this->auditService->record(
            admin: $request->user(),
            action: 'category.updated',
            targetType: 'category',
            targetId: $category->id,
            targetLabel: "{$category->name} ({$category->type})",
            details: [
                'before' => $before,
                'after' => $category->only(['name', 'type', 'icon', 'color', 'sort_order', 'is_active']),
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    /**
     * Toggle the active status of a category.
     */
    public function toggle(Request $request, Category $category): RedirectResponse
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $statusLabel = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->auditService->record(
            admin: $request->user(),
            action: 'category.toggled',
            targetType: 'category',
            targetId: $category->id,
            targetLabel: "{$category->name} ({$category->type})",
            details: ['is_active' => $category->is_active],
            request: $request,
        );

        return back()->with('success', "Kategori \"{$category->name}\" berhasil {$statusLabel}.");
    }

    /**
     * Remove a category only when it has no associated transactions.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $transactionCount = $category->transactions()->count();

        if ($transactionCount > 0) {
            return back()->with(
                'error',
                "Kategori \"{$category->name}\" tidak dapat dihapus karena masih dipakai oleh {$transactionCount} transaksi. Silakan nonaktifkan saja.",
            );
        }

        $label = "{$category->name} ({$category->type})";
        $categoryId = $category->id;
        $category->delete();

        $this->auditService->record(
            admin: $request->user(),
            action: 'category.deleted',
            targetType: 'category',
            targetId: $categoryId,
            targetLabel: $label,
            request: $request,
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil dihapus.");
    }
}
