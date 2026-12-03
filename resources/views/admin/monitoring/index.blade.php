<x-admin-layout
    title="Monitoring Global"
    heading="Monitoring Transaksi & Statistik Global"
    subheading="Pantauan read-only volume keuangan dan aktivitas pencatatan seluruh pengguna"
>
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.monitoring.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="start_date" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Dari Tanggal</label>
                <input
                    id="start_date"
                    name="start_date"
                    type="date"
                    value="{{ $filters['start_date'] }}"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
            </div>

            <div>
                <label for="end_date" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Sampai Tanggal</label>
                <input
                    id="end_date"
                    name="end_date"
                    type="date"
                    value="{{ $filters['end_date'] }}"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
            </div>

            <div>
                <label for="user_id" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Filter User</label>
                <select
                    id="user_id"
                    name="user_id"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option value="">Semua User</option>
                    @foreach ($regularUsers as $regularUser)
                        <option value="{{ $regularUser->id }}" @selected($filters['user_id'] === $regularUser->id)>
                            {{ $regularUser->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="type" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400">Tipe</label>
                <select
                    id="type"
                    name="type"
                    class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option value="all" @selected($filters['type'] === 'all')>Semua Tipe</option>
                    <option value="income" @selected($filters['type'] === 'income')>Pemasukan</option>
                    <option value="expense" @selected($filters['type'] === 'expense')>Pengeluaran</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="min-h-[44px] flex-1 rounded-xl bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    Filter
                </button>
                <a
                    href="{{ route('admin.monitoring.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                >
                    Reset
                </a>
            </div>
        </div>
    </form>

    {{-- Summary KPI Grid --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pemasukan</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                Rp{{ number_format($summary['total_income'], 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Pengeluaran</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-rose-600 dark:text-rose-400">
                Rp{{ number_format($summary['total_expense'], 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Arus Kas Bersih</p>
            <p class="mt-2 text-2xl font-bold tabular-nums {{ $summary['net_cashflow'] >= 0 ? 'text-slate-900 dark:text-slate-100' : 'text-rose-600 dark:text-rose-400' }}">
                {{ $summary['net_cashflow'] < 0 ? '-' : '' }}Rp{{ number_format(abs($summary['net_cashflow']), 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktivitas Periode</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-slate-100">
                {{ number_format($summary['transaction_count']) }} trx
            </p>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                dari {{ number_format($summary['active_users_count']) }} user aktif
            </p>
        </div>
    </div>

    {{-- Per-User Breakdown --}}
    @if ($perUserStats->isNotEmpty())
        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Ringkasan per Pengguna</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Jumlah Transaksi</th>
                            <th class="px-5 py-3 text-right">Pemasukan</th>
                            <th class="px-5 py-3 text-right">Pengeluaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($perUserStats as $row)
                            @php $owner = $userMap->get($row->user_id); @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $owner?->name ?? 'User Terhapus' }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $owner?->email ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3 tabular-nums text-slate-700 dark:text-slate-300">{{ number_format((int) $row->transaction_count) }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                                    Rp{{ number_format((float) $row->total_income, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-rose-600 dark:text-rose-400">
                                    Rp{{ number_format((float) $row->total_expense, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Read-only Global Transactions Table --}}
    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Daftar Transaksi Global (Read-Only)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan transaksi lintas user pada periode terpilih</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                {{ number_format($transactions->total()) }} data
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Catatan</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($transactions as $transaction)
                        <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-5 py-3 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                {{ $transaction->transaction_date->format('d M Y H:i') }}
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 dark:text-slate-100">{{ $transaction->user?->name ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $transaction->category?->color ?? 'bg-slate-100 text-slate-600' }}">
                                        <x-category-icon :name="$transaction->category?->icon ?? 'tag'" class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="text-slate-800 dark:text-slate-200">{{ $transaction->category?->name ?? 'Tanpa Kategori' }}</span>
                                </div>
                            </td>
                            <td class="max-w-xs truncate px-5 py-3 text-slate-600 dark:text-slate-400">
                                {{ $transaction->note ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums {{ $transaction->type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada transaksi pada periode dan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                {{ $transactions->links() }}
            </div>
        @endif
    </section>
</x-admin-layout>
