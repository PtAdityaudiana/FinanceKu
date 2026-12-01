@extends('layouts.app')

@section('title', 'Dashboard - ' . config('app.name', 'FinanceKu'))

@php
    $formattedNetBalance = ($netBalance < 0 ? '-' : '') . 'Rp ' . number_format(abs($netBalance), 0, ',', '.');

    $statusBadgeClasses = match ($comparison['expense_status']) {
        'saving' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
        'overspending' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
        default => 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    };

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $budgetItems = $budgetOverview['items'];
    $exceededAlerts = $budgetOverview['exceeded_alerts'];
    $firstBudgetTab = array_key_first($budgetItems) ?? 'daily';
@endphp

@section('content')
    <div class="space-y-4">
        <!-- Header Sapaan, Badge Streak, Toggle Tema, & Keluar -->
        <header class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">FinanceKu</p>
                <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Halo, {{ $user->name }}</h1>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <div
                    title="Streak pencatatan harian"
                    class="inline-flex min-h-[44px] items-center gap-1 rounded-full border px-3 text-xs font-bold tabular-nums {{ $visibleStreak > 0 ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300' : 'border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400' }}"
                >
                    <span aria-hidden="true">🔥</span>
                    <span>{{ $visibleStreak }} Hari</span>
                </div>

                <x-theme-toggle />

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar"
                        aria-label="Keluar dari akun"
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 active:scale-95 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                    </button>
                </form>
            </div>
        </header>

        <!-- Banner Peringatan Lembut Over-Budget -->
        @if (count($exceededAlerts) > 0)
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800 shadow-xs dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                        <div class="space-y-1 text-xs font-medium tabular-nums">
                            @foreach ($exceededAlerts as $alert)
                                <p>{{ $alert }}</p>
                            @endforeach
                        </div>
                    </div>
                    <a
                        href="{{ route('budgets.index') }}"
                        class="inline-flex min-h-[44px] shrink-0 items-center px-1.5 text-xs font-semibold text-rose-700 underline underline-offset-2 hover:text-rose-900 dark:text-rose-300 dark:hover:text-rose-100"
                    >
                        Atur
                    </a>
                </div>
            </div>
        @endif

        <!-- Kartu Utama Sisa Uang -->
        <section class="rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-lg shadow-emerald-600/20 dark:from-emerald-700 dark:to-teal-800 dark:shadow-black/30">
            <p class="text-xs font-medium text-emerald-100">Total Sisa Uang</p>
            <p class="mt-1 text-3xl font-extrabold tracking-tight tabular-nums">{{ $formattedNetBalance }}</p>

            <div class="mt-5 grid grid-cols-2 gap-3 border-t border-white/15 pt-3.5">
                <div>
                    <p class="text-[11px] font-medium text-emerald-100">Masuk Hari Ini</p>
                    <p class="mt-0.5 text-sm font-bold text-white tabular-nums">
                        +Rp {{ number_format($comparison['today_income'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="border-l border-white/15 pl-3">
                    <p class="text-[11px] font-medium text-emerald-100">Keluar Hari Ini</p>
                    <p class="mt-0.5 text-sm font-bold text-white tabular-nums">
                        -Rp {{ number_format($comparison['today_expense'], 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Kartu Sisa Budget Aktif -->
        @if (! $budgetOverview['has_any_budget'])
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Target Budget Belum Diatur</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pasang batas pengeluaran agar keuangan lebih terkontrol.</p>
                    </div>
                    <a
                        href="{{ route('budgets.index') }}"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                    >
                        Atur Budget Sekarang
                    </a>
                </div>
            </section>
        @else
            <section
                x-data="{ activeTab: @js($firstBudgetTab) }"
                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Sisa Budget Aktif</h2>
                    <a
                        href="{{ route('budgets.index') }}"
                        class="inline-flex min-h-[44px] items-center px-1.5 text-xs font-semibold text-emerald-600 transition hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300"
                    >
                        Atur
                    </a>
                </div>

                @if (count($budgetItems) > 1)
                    <div class="mt-2 grid gap-1.5 rounded-xl bg-slate-100 p-1 dark:bg-slate-800" style="grid-template-columns: repeat({{ count($budgetItems) }}, minmax(0, 1fr));">
                        @foreach ($budgetItems as $periodKey => $item)
                            @php
                                $dotClass = match ($item['status']) {
                                    'exceeded' => 'bg-rose-500',
                                    'warning' => 'bg-amber-500',
                                    default => 'bg-emerald-500',
                                };
                            @endphp
                            <button
                                type="button"
                                @click="activeTab = '{{ $periodKey }}'"
                                :class="activeTab === '{{ $periodKey }}' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200'"
                                class="flex min-h-[44px] items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-semibold transition"
                            >
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                <span>{{ $item['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-3.5">
                    @foreach ($budgetItems as $periodKey => $item)
                        @php
                            $barClass = match ($item['status']) {
                                'exceeded' => 'bg-rose-500',
                                'warning' => 'bg-amber-500',
                                default => 'bg-emerald-500',
                            };
                            $textClass = match ($item['status']) {
                                'exceeded' => 'text-rose-600 dark:text-rose-400',
                                'warning' => 'text-amber-600 dark:text-amber-400',
                                default => 'text-emerald-600 dark:text-emerald-400',
                            };
                            $statusPillClass = match ($item['status']) {
                                'exceeded' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                'warning' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                default => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                            };
                            $statusLabel = match ($item['status']) {
                                'exceeded' => 'Melebihi Batas',
                                'warning' => 'Mendekati Batas',
                                default => 'Aman',
                            };
                        @endphp
                        <div x-show="activeTab === '{{ $periodKey }}'" class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ $item['status'] === 'exceeded' ? 'Melebihi batas' : 'Sisa jatah' }} {{ strtolower($item['label']) }}
                                        </span>
                                        @if ($item['is_dynamic'])
                                            <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700 dark:bg-teal-500/15 dark:text-teal-300">
                                                Dinamis
                                            </span>
                                        @endif
                                        @if (! empty($item['period_range_label']))
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $item['period_range_label'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xl font-extrabold tracking-tight tabular-nums {{ $textClass }}">
                                        @if ($item['status'] === 'exceeded')
                                            -Rp {{ number_format($item['over_amount'], 0, ',', '.') }}
                                        @else
                                            Rp {{ number_format($item['remaining'], 0, ',', '.') }}
                                        @endif
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusPillClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <!-- Progress Bar -->
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $barClass }}"
                                    style="width: {{ $item['progress_percentage'] }}%"
                                ></div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                <span>Terpakai <strong class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($item['spent'], 0, ',', '.') }}</strong></span>
                                <span>Batas <strong class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($item['limit'], 0, ',', '.') }}</strong> ({{ $item['percentage'] }}%)</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Kartu Komparasi Hari Ini vs Kemarin -->
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Hari Ini vs Kemarin</h2>
                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $statusBadgeClasses }}">
                    {{ $comparison['expense_status_text'] }}
                </span>
            </div>

            <div class="mt-3.5 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/70">
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pengeluaran Hari Ini</p>
                    <p class="mt-1 text-base font-bold tabular-nums {{ $comparison['expense_status'] === 'overspending' ? 'text-rose-600 dark:text-rose-400' : ($comparison['expense_status'] === 'saving' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-slate-100') }}">
                        Rp {{ number_format($comparison['today_expense'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/70">
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pengeluaran Kemarin</p>
                    <p class="mt-1 text-base font-bold text-slate-700 tabular-nums dark:text-slate-200">
                        Rp {{ number_format($comparison['yesterday_expense'], 0, ',', '.') }}
                    </p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs text-slate-500 tabular-nums dark:border-slate-800 dark:text-slate-400">
                <span>Pemasukan Hari Ini: <strong class="font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($comparison['today_income'], 0, ',', '.') }}</strong></span>
                <span>Kemarin: <strong class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($comparison['yesterday_income'], 0, ',', '.') }}</strong></span>
            </div>
        </section>

        <!-- Daftar Aktivitas Terakhir (Max 5 Transaksi) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Aktivitas Terakhir</h2>
                <a
                    href="{{ route('transactions.index') }}"
                    class="inline-flex min-h-[44px] items-center px-1.5 text-xs font-semibold text-emerald-600 transition hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300"
                >
                    Lihat Semua
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Belum ada aktivitas transaksi</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Mulai catat pemasukan atau pengeluaran pertamamu hari ini.</p>
                    <button
                        type="button"
                        @click="$dispatch('open-quick-add')"
                        class="mt-4 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                    >
                        Catat Transaksi
                    </button>
                </div>
            @else
                <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white shadow-sm dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900">
                    @foreach ($recentTransactions as $transaction)
                        @php
                            $isIncome = $transaction->type === 'income';
                            $txDate = $transaction->transaction_date;
                            $dateText = $txDate->isToday()
                                ? 'Hari Ini'
                                : ($txDate->isYesterday()
                                    ? 'Kemarin'
                                    : $txDate->day . ' ' . ($months[$txDate->month] ?? $txDate->format('M')));
                        @endphp
                        <div class="flex items-center justify-between gap-3 p-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $transaction->category->color }}">
                                    <x-category-icon :name="$transaction->category->icon" class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $transaction->category->name }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $dateText }} &middot; {{ $txDate->format('H:i') }}
                                        @if ($transaction->note)
                                            &middot; {{ $transaction->note }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <p class="shrink-0 text-sm font-bold tabular-nums {{ $isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $isIncome ? '+' : '-' }}Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
