<x-admin-layout
    title="Edit User"
    heading="Edit Akun: {{ $managedUser->name }}"
    subheading="Perbarui detail akun, role, status aktif, atau reset password"
>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <form
            method="POST"
            action="{{ route('admin.users.update', $managedUser) }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2"
        >
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">Nama Lengkap</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name', $managedUser->name) }}"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        value="{{ old('email', $managedUser->email) }}"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="role" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">Role Akun</label>
                    <select
                        id="role"
                        name="role"
                        class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="user" @selected(old('role', $managedUser->role) === 'user')>User Biasa</option>
                        <option value="admin" @selected(old('role', $managedUser->role) === 'admin')>Administrator</option>
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-end">
                    <label class="flex min-h-[44px] w-full cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 dark:border-slate-700 dark:bg-slate-800">
                        <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Status Akun Aktif</span>
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', $managedUser->is_active))
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                    </label>
                </div>
            </div>

            {{-- Optional Password Reset --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/60">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Reset Password (Opsional)</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Kosongkan jika tidak ingin mengubah password akun ini.</p>

                <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Password Baru</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                        @error('password')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Konfirmasi Password Baru</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            minlength="8"
                            placeholder="Ulangi password baru"
                            class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex min-h-[44px] items-center rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>

        {{-- Metadata Summary Card --}}
        <aside class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan Akun</p>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Total Transaksi</dt>
                        <dd class="font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($managedUser->transactions_count) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Pengaturan Budget</dt>
                        <dd class="font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($managedUser->budgets_count) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Streak Harian</dt>
                        <dd class="font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $managedUser->current_streak }} hari</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Login Terakhir</dt>
                        <dd class="text-xs tabular-nums text-slate-700 dark:text-slate-300">{{ $managedUser->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Terdaftar</dt>
                        <dd class="text-xs tabular-nums text-slate-700 dark:text-slate-300">{{ $managedUser->created_at?->format('d M Y') }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
</x-admin-layout>
