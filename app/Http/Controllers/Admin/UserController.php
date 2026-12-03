<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AdminAuditService $auditService,
    ) {}

    /**
     * Display a paginated listing of application accounts.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'in:all,user,admin'],
            'status' => ['nullable', 'in:all,active,inactive'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'role' => $validated['role'] ?? 'all',
            'status' => $validated['status'] ?? 'all',
        ];

        $users = User::query()
            ->withCount('transactions')
            ->when(
                $filters['search'] !== '',
                fn ($q) => $q->where(function ($subQuery) use ($filters): void {
                    $subQuery->where('name', 'like', '%'.$filters['search'].'%')
                        ->orWhere('email', 'like', '%'.$filters['search'].'%');
                }),
            )
            ->when(
                in_array($filters['role'], [User::ROLE_USER, User::ROLE_ADMIN], true),
                fn ($q) => $q->where('role', $filters['role']),
            )
            ->when(
                $filters['status'] === 'active',
                fn ($q) => $q->where('is_active', true),
            )
            ->when(
                $filters['status'] === 'inactive',
                fn ($q) => $q->where('is_active', false),
            )
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new user account.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created user account in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
            'email_verified_at' => now(),
            'current_streak' => 0,
        ]);

        $this->auditService->record(
            admin: $request->user(),
            action: 'user.created',
            targetType: 'user',
            targetId: $user->id,
            targetLabel: "{$user->name} ({$user->email})",
            details: [
                'role' => $user->role,
                'is_active' => $user->is_active,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->name}\" berhasil dibuat.");
    }

    /**
     * Show the form for editing an existing user account.
     */
    public function edit(User $user): View
    {
        $user->loadCount(['transactions', 'budgets']);

        return view('admin.users.edit', [
            'managedUser' => $user,
        ]);
    }

    /**
     * Update an existing user account in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $actingAdmin = $request->user();

        if ($user->id === $actingAdmin->id) {
            if ($validated['role'] !== User::ROLE_ADMIN) {
                return back()
                    ->withInput()
                    ->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
            }

            if (! $validated['is_active']) {
                return back()
                    ->withInput()
                    ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
        }

        $isLosingActiveAdminStatus = $user->isAdmin()
            && $user->is_active
            && ($validated['role'] !== User::ROLE_ADMIN || ! $validated['is_active']);

        if ($isLosingActiveAdminStatus && $this->activeAdminCount() <= 1) {
            return back()
                ->withInput()
                ->with('error', 'Minimal harus ada satu akun Admin aktif di sistem.');
        }

        $before = $user->only(['name', 'email', 'role', 'is_active']);
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
        ];

        $passwordReset = false;

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
            $passwordReset = true;
        }

        $user->update($payload);

        $this->auditService->record(
            admin: $actingAdmin,
            action: 'user.updated',
            targetType: 'user',
            targetId: $user->id,
            targetLabel: "{$user->name} ({$user->email})",
            details: [
                'before' => $before,
                'after' => $user->only(['name', 'email', 'role', 'is_active']),
                'password_reset' => $passwordReset,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->name}\" berhasil diperbarui.");
    }

    /**
     * Toggle active/inactive status of a user account.
     */
    public function toggle(Request $request, User $user): RedirectResponse
    {
        $actingAdmin = $request->user();

        if ($user->id === $actingAdmin->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->isAdmin() && $user->is_active && $this->activeAdminCount() <= 1) {
            return back()->with('error', 'Minimal harus ada satu akun Admin aktif di sistem.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->auditService->record(
            admin: $actingAdmin,
            action: 'user.toggled',
            targetType: 'user',
            targetId: $user->id,
            targetLabel: "{$user->name} ({$user->email})",
            details: ['is_active' => $user->is_active],
            request: $request,
        );

        return back()->with('success', "Akun \"{$user->name}\" berhasil {$statusLabel}.");
    }

    /**
     * Remove a user account and its associated finance data.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actingAdmin = $request->user();

        if ($user->id === $actingAdmin->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdmin() && $user->is_active && $this->activeAdminCount() <= 1) {
            return back()->with('error', 'Tidak dapat menghapus satu-satunya akun Admin aktif.');
        }

        $label = "{$user->name} ({$user->email})";
        $deletedId = $user->id;
        $role = $user->role;
        $user->delete();

        $this->auditService->record(
            admin: $actingAdmin,
            action: 'user.deleted',
            targetType: 'user',
            targetId: $deletedId,
            targetLabel: $label,
            details: ['role' => $role],
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->name}\" berhasil dihapus.");
    }

    /**
     * Count currently active administrator accounts.
     */
    private function activeAdminCount(): int
    {
        return User::where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->count();
    }
}
