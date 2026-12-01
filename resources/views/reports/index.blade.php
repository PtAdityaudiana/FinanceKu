@extends('layouts.app')

@section('title', 'Laporan Keuangan - ' . config('app.name', 'FinanceKu'))

@php
    $summary = $report['summary'];
    $budget = $report['budget_comparison'];
    $hasTransactions = $summary['transaction_count'] > 0;
    $netFormatted = ($summary['net_cashflow'] < 0 ? '-' : '') . 'Rp ' . number_format(abs($summary['net_cashflow']), 0, ',', '.');
    $exportParams = [
        'start_date' => $startDate,
        'end_date' => $endDate,
    ];

    $budgetCardClass = match ($budget['status']) {
        'safe' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        'exceeded' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
        default => 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    };
@endphp

@section('content')
    <div
        x-data="{
            preset: @js($activePreset),
            startDate: @js($startDate),
            endDate: @js($endDate),
            presets: @js($presets),

            applyPreset(key) {
                this.preset = key;
                if (key !== 'custom' && this.presets[key]) {
                    this.startDate = this.presets[key].start;
                    this.endDate = this.presets[key].end;
                    this.$nextTick(() => this.$refs.filterForm.submit());
                }
            }
        }"
        class="space-y-4"
    >
        <!-- Header -->
        <header>
            <p class="text-xs font-semibold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">FinanceKu</p>
            <h1 class="mt-0.5 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Laporan &amp; Ekspor</h1>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Periode aktif: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $report['period_label'] }}</strong></p>
        </header>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Filter Periode & Preset Cepat -->
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="mb-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Pilih Periode Laporan</p>

            @if (! empty($customCycleLabel))
                <button
                    type="button"
                    @click="applyPreset('current_cycle')"
                    :class="preset === 'current_cycle'
                        ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500/30 dark:border-emerald-400 dark:bg-emerald-500/15 dark:text-emerald-300'
                        : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'"
                    class="mb-2 min-h-[44px] w-full rounded-xl border px-3 py-2 text-xs font-semibold transition"
                >
                    Siklus Budget Aktif ({{ $customCycleLabel }})
                </button>
            @endif

            <div class="grid grid-cols-2 gap-2">
                @foreach ([
                    'this_week' => 'Minggu Ini',
                    'this_month' => 'Bulan Ini',
                    'last_month' => 'Bulan Lalu',
                    'custom' => 'Rentang Kustom',
                ] as $key => $label)
                    <button
                        type="button"
                        @click="applyPreset('{{ $key }}')"
                        :class="preset === '{{ $key }}'
                            ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500/30 dark:border-emerald-400 dark:bg-emerald-500/15 dark:text-emerald-300'
                            : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'"
                        class="min-h-[44px] rounded-xl border px-3 py-2 text-xs font-semibold transition"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <form
                x-ref="filterForm"
                method="GET"
                action="{{ route('reports.index') }}"
                class="mt-3.5 space-y-3"
            >
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="report-start-date" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">Dari Tanggal</label>
                        <input
                            id="report-start-date"
                            name="start_date"
                            type="date"
                            x-model="startDate"
                            @change="preset = 'custom'"
                            required
                            class="block min-h-[44px] w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                    </div>
                    <div>
                        <label for="report-end-date" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">Sampai Tanggal</label>
                        <input
                            id="report-end-date"
                            name="end_date"
                            type="date"
                            x-model="endDate"
                            @change="preset = 'custom'"
                            required
                            class="block min-h-[44px] w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    class="flex min-h-[44px] w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white"
                >
                    Tampilkan Pratinjau
                </button>
            </form>
        </section>

        <!-- Kartu Pratinjau Ringkasan -->
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Ringkasan Periode</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $summary['transaction_count'] }} transaksi
                </span>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2.5">
                <div class="rounded-xl bg-emerald-50/70 p-3 dark:bg-emerald-500/15">
                    <p class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">Total Masuk</p>
                    <p class="mt-0.5 text-base font-bold text-emerald-700 tabular-nums dark:text-emerald-300">
                        +Rp {{ number_format($summary['total_income'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl bg-rose-50/70 p-3 dark:bg-rose-500/15">
                    <p class="text-[11px] font-medium text-rose-700 dark:text-rose-300">Total Keluar</p>
                    <p class="mt-0.5 text-base font-bold text-rose-700 tabular-nums dark:text-rose-300">
                        -Rp {{ number_format($summary['total_expense'], 0, ',', '.') }}
                    </p>
                </div>
            </div>

            <div class="mt-2.5 flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/70">
                <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Saldo Bersih Periode</span>
                <span class="text-sm font-extrabold tabular-nums {{ $summary['net_cashflow'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                    {{ $netFormatted }}
                </span>
            </div>

            @if ($budget['available'])
                <div class="mt-2.5 rounded-xl border px-3 py-2 text-xs font-medium tabular-nums {{ $budgetCardClass }}">
                    {{ $budget['status_text'] }}
                </div>
            @endif

            @if (count($report['expense_by_category']) > 0)
                <div class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <p class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Pengeluaran per Kategori</p>
                    <div class="space-y-2">
                        @foreach ($report['expense_by_category'] as $categoryRow)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="truncate text-slate-700 dark:text-slate-200">
                                    {{ $categoryRow['category_name'] }}
                                    <span class="text-slate-400 dark:text-slate-500">({{ $categoryRow['transaction_count'] }}x)</span>
                                </span>
                                <span class="shrink-0 font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                    Rp {{ number_format($categoryRow['total'], 0, ',', '.') }}
                                    <span class="text-slate-400 dark:text-slate-500">({{ number_format($categoryRow['percentage'], 1, ',', '.') }}%)</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <!-- Empty State atau 3 Tombol Unduh -->
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Unduh Laporan</h2>

            @if (! $hasTransactions)
                <div class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center dark:border-slate-700 dark:bg-slate-800/50">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Tidak ada transaksi pada periode ini</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Pilih rentang tanggal lain atau catat transaksi baru terlebih dahulu sebelum mengunduh laporan.
                    </p>
                </div>

                <div class="mt-3 space-y-2.5">
                    <button
                        type="button"
                        disabled
                        class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-400 dark:bg-slate-800 dark:text-slate-600"
                    >
                        Unduh PDF
                    </button>
                    <button
                        type="button"
                        disabled
                        class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-400 dark:bg-slate-800 dark:text-slate-600"
                    >
                        Unduh Excel (.xlsx)
                    </button>
                    <button
                        type="button"
                        disabled
                        class="flex min-h-[48px] w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-400 dark:bg-slate-800 dark:text-slate-600"
                    >
                        Unduh CSV (.csv)
                    </button>
                </div>
            @else
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Pilih format file yang ingin disimpan untuk periode {{ $report['period_label'] }}.
                </p>

                <div class="mt-3.5 space-y-2.5">
                    <a
                        href="{{ route('reports.export.pdf', $exportParams) }}"
                        class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-rose-700 active:scale-[0.99]"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        <span>Unduh PDF</span>
                    </a>

                    <a
                        href="{{ route('reports.export.excel', $exportParams) }}"
                        class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 active:scale-[0.99]"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" />
                        </svg>
                        <span>Unduh Excel (.xlsx)</span>
                    </a>

                    <a
                        href="{{ route('reports.export.csv', $exportParams) }}"
                        class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 active:scale-[0.99] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Unduh CSV (.csv)</span>
                    </a>
                </div>
            @endif
        </section>
    </div>
@endsection
