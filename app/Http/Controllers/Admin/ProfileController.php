<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminPasswordRequest;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Services\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AdminAuditService $auditService,
    ) {}

    /**
     * Display the administrator profile and password settings page.
     */
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', [
            'admin' => $request->user(),
        ]);
    }

    /**
     * Update the administrator's name and email.
     */
    public function update(UpdateAdminProfileRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $before = $admin->only(['name', 'email']);

        $admin->update($request->validated());

        $this->auditService->record(
            admin: $admin,
            action: 'profile.updated',
            targetType: 'profile',
            targetId: $admin->id,
            targetLabel: "{$admin->name} ({$admin->email})",
            details: [
                'before' => $before,
                'after' => $admin->only(['name', 'email']),
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }

    /**
     * Update the administrator's password.
     */
    public function updatePassword(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        $admin = $request->user();

        $admin->update([
            'password' => $request->validated('password'),
        ]);

        $this->auditService->record(
            admin: $admin,
            action: 'profile.password_updated',
            targetType: 'profile',
            targetId: $admin->id,
            targetLabel: "{$admin->name} ({$admin->email})",
            request: $request,
        );

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Password admin berhasil diperbarui.');
    }
}
