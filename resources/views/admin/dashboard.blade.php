<x-admin-layout
    title="Dashboard"
    heading="Dashboard Admin"
    subheading="Ringkasan sistem, master data kategori, akun pengguna, dan aktivitas terbaru"
>
    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Total Users --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pengguna Biasa</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($stats['total_users']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $stats['active_users'] }} aktif</span>
                &middot; {{ $stats['inactive_users'] }} nonaktif &middot; {{ $stats['total_admins'] }} admin
            </p>
        </div>

        {{-- Master Categories --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Master Kategori</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($stats['total_categories']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $stats['active_categories'] }} aktif</span>
                &middot; {{ $stats['expense_categories'] }} pengeluaran &middot; {{ $stats['income_categories'] }} pemasukan
            </p>
        </div>

        {{-- Total Transactions --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Transaksi</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($stats['total_transactions']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <span class="font-semibold text-sky-600 dark:text-sky-400">{{ $stats['today_transactions'] }} transaksi</span> tercatat hari ini
            </p>
        </div>

        {{-- Monthly Global Volume --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Volume Bulan Ini</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-lg font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                +Rp{{ number_format($stats['monthly_income'], 0, ',', '.') }}
            </p>
            <p class="mt-0.5 text-sm font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                -Rp{{ number_format($stats['monthly_expense'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Main Two-Column Overview --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Recent Users --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Akun Terbaru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">5 akun terakhir yang terdaftar di sistem</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                    Kelola Semua &rarr;
                </a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($recentUsers as $recentUser)
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $recentUser->name }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $recentUser->email }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $recentUser->isAdmin() ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $recentUser->isAdmin() ? 'Admin' : 'User' }}
                            </span>
                            <span class="text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                {{ $recentUser->transactions_count }} trx
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada akun terdaftar.</p>
                @endforelse
            </div>
        </section>

        {{-- Top Categories Donut Chart --}}
        <section
            x-data="{
                activeIndex: null,
                slices: @js($donutSlices),
                total: {{ $donutTotal }},
                get activeSlice() {
                    return this.activeIndex !== null ? this.slices[this.activeIndex] : null;
                }
            }"
            class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Kategori Terpopuler</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Distribusi pemakaian kategori pada transaksi</p>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                    Kelola Kategori &rarr;
                </a>
            </div>

            @if (count($donutSlices) > 0)
                <div class="flex flex-1 flex-col items-center gap-6 p-5 sm:flex-row">
                    {{-- SVG Donut Chart --}}
                    <div class="relative flex h-44 w-44 shrink-0 items-center justify-center">
                        <svg viewBox="0 0 180 180" class="h-full w-full -rotate-90" role="img" aria-label="Donut chart kategori terpopuler">
                            <circle
                                cx="90"
                                cy="90"
                                r="68"
                                fill="none"
                                stroke-width="24"
                                class="stroke-slate-100 dark:stroke-slate-800"
                            />
                            @foreach ($donutSlices as $index => $slice)
                                <circle
                                    cx="90"
                                    cy="90"
                                    r="68"
                                    fill="none"
                                    stroke="{{ $slice['hex'] }}"
                                    stroke-dasharray="{{ $slice['dash_length'] }} {{ $slice['dash_gap'] }}"
                                    stroke-dashoffset="{{ $slice['dash_offset'] }}"
                                    @mouseenter="activeIndex = {{ $index }}"
                                    @mouseleave="activeIndex = null"
                                    @click="activeIndex = activeIndex === {{ $index }} ? null : {{ $index }}"
                                    :stroke-width="activeIndex === {{ $index }} ? 28 : 24"
                                    :class="activeIndex !== null && activeIndex !== {{ $index }} ? 'opacity-35' : 'opacity-100'"
                                    class="cursor-pointer transition-all duration-150"
                                />
                            @endforeach
                        </svg>

                        {{-- Center Donut Readout --}}
                        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-5 text-center">
                            <template x-if="activeSlice === null">
                                <div>
                                    <p class="text-2xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ number_format($donutTotal) }}</p>
                                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Transaksi</p>
                                </div>
                            </template>
                            <template x-if="activeSlice !== null">
                                <div class="max-w-[100px]">
                                    <p class="text-xl font-bold tabular-nums text-slate-900 dark:text-slate-100" x-text="activeSlice.percentage + '%'"></p>
                                    <p class="truncate text-[11px] font-semibold text-slate-700 dark:text-slate-200" x-text="activeSlice.name"></p>
                                    <p class="text-[10px] tabular-nums text-slate-500 dark:text-slate-400" x-text="activeSlice.count + ' trx'"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Interactive Legend --}}
                    <div class="w-full min-w-0 flex-1 space-y-2">
                        @foreach ($donutSlices as $index => $slice)
                            <button
                                type="button"
                                @mouseenter="activeIndex = {{ $index }}"
                                @mouseleave="activeIndex = null"
                                @click="activeIndex = activeIndex === {{ $index }} ? null : {{ $index }}"
                                :class="activeIndex === {{ $index }} ? 'bg-slate-100/90 dark:bg-slate-800' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50'"
                                class="flex w-full items-center justify-between gap-2.5 rounded-xl px-2.5 py-1.5 text-left transition"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $slice['hex'] }}"></span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                            {{ $slice['name'] }}
                                            @unless ($slice['is_active'])
                                                <span class="text-[10px] font-normal text-rose-500">(Nonaktif)</span>
                                            @endunless
                                        </p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $slice['type_label'] }}</p>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right tabular-nums">
                                    <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $slice['percentage'] }}%</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ number_format($slice['count']) }} trx</p>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-3 px-5 py-10 text-center">
                    <div class="flex h-28 w-28 items-center justify-center rounded-full border-[14px] border-slate-100 dark:border-slate-800">
                        <span class="text-sm font-bold tabular-nums text-slate-400">0</span>
                    </div>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada transaksi tercatat untuk ditampilkan pada grafik.</p>
                </div>
            @endif
        </section>
    </div>

    {{-- Recent Audit Logs --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Aktivitas Admin Terbaru</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Audit log perubahan master data & akun</p>
            </div>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                Lihat Audit Log &rarr;
            </a>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($recentAuditLogs as $log)
                <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                            {{ $log->actionLabel() }}
                        </span>
                        <span class="truncate font-medium text-slate-800 dark:text-slate-200">{{ $log->target_label }}</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <span>oleh {{ $log->admin?->name ?? 'Sistem' }}</span>
                        <span class="tabular-nums">{{ $log->created_at?->format('d M Y H:i') }}</span>
                    </div>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada aktivitas admin yang tercatat.</p>
            @endforelse
        </div>
    </section>
</x-admin-layout>
