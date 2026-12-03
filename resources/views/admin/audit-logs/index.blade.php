<x-admin-layout
    title="Audit Log"
    heading="Audit Log Aktivitas Admin"
    subheading="Riwayat perubahan master kategori, akun user, dan pengaturan profil administrator"
>
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <label for="search" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Cari Target / Aksi</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] }}"
                    placeholder="Nama kategori, email user..."
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
            </div>

            <div>
                <label for="target_type" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Modul Target</label>
                <select
                    id="target_type"
                    name="target_type"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option value="all" @selected($filters['target_type'] === 'all')>Semua Modul</option>
                    <option value="category" @selected($filters['target_type'] === 'category')>Master Kategori</option>
                    <option value="user" @selected($filters['target_type'] === 'user')>Akun User</option>
                    <option value="profile" @selected($filters['target_type'] === 'profile')>Profil Admin</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="min-h-[44px] flex-1 rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    Terapkan
                </button>
                <a
                    href="{{ route('admin.audit-logs.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                >
                    Reset
                </a>
            </div>
        </div>
    </form>

    {{-- Logs Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Admin</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Target</th>
                        <th class="px-5 py-3.5">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($logs as $log)
                        <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                {{ $log->created_at?->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $log->admin?->name ?? 'Sistem' }}</p>
                                <p class="text-xs text-slate-400">{{ $log->admin?->email ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                    {{ $log->actionLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-200">{{ $log->target_label }}</p>
                                <p class="text-[11px] uppercase tracking-wider text-slate-400">{{ $log->target_type }} @if ($log->target_id) #{{ $log->target_id }} @endif</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada catatan audit log.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>
