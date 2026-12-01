@extends('layouts.app')

@section('title', 'Pengaturan Budget - ' . config('app.name', 'FinanceKu'))

@php
    $initialMonthly = old('monthly_amount', $monthlyBudget ? (string) (int) round((float) $monthlyBudget->amount) : '');
    $initialWeekly = old('weekly_amount', $weeklyBudget ? (string) (int) round((float) $weeklyBudget->amount) : '');
    $initialDaily = old('daily_amount', ($dailyBudget && ! $dailyBudget->is_dynamic) ? (string) (int) round((float) $dailyBudget->amount) : '');
    $initialDynamic = old('is_dynamic_daily', $dailyBudget?->is_dynamic ? '1' : '0') === '1'
        || old('is_dynamic_daily') === true;

    $dynamicContext = $overview['dynamic_context'];
    $savedCycleStartDay = (int) ($monthlyBudget?->cycle_start_day ?? 1);
    $initialCycleStartDay = (int) old('cycle_start_day', $savedCycleStartDay);
    $todayIso = now()->toDateString();
@endphp

@section('content')
    <div
        x-data="{
            monthlyRaw: @js(preg_replace('/\D/', '', (string) $initialMonthly)),
            monthlyFormatted: '',
            weeklyRaw: @js(preg_replace('/\D/', '', (string) $initialWeekly)),
            weeklyFormatted: '',
            dailyRaw: @js(preg_replace('/\D/', '', (string) $initialDaily)),
            dailyFormatted: '',
            isDynamicDaily: {{ $initialDynamic ? 'true' : 'false' }},
            cycleStartDay: {{ $initialCycleStartDay }},
            savedCycleStartDay: {{ $savedCycleStartDay }},
            spentBeforeToday: {{ (float) $dynamicContext['spent_before_today'] }},
            todayIso: @js($todayIso),
            submitting: false,
            months: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],

            init() {
                this.monthlyFormatted = this.formatThousands(this.monthlyRaw);
                this.weeklyFormatted = this.formatThousands(this.weeklyRaw);
                this.dailyFormatted = this.formatThousands(this.dailyRaw);
            },

            formatThousands(digits) {
                const clean = String(digits || '').replace(/\D/g, '');
                return clean ? clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
            },

            updateAmount(field, value) {
                const digits = String(value).replace(/\D/g, '').replace(/^0+/, '');
                this[`${field}Raw`] = digits;
                this[`${field}Formatted`] = this.formatThousands(digits);
            },

            daysInMonth(year, monthIndex) {
                return new Date(year, monthIndex + 1, 0).getDate();
            },

            get cycleInfo() {
                const [y, m, d] = this.todayIso.split('-').map(Number);
                const today = new Date(y, m - 1, d);
                const startDay = Math.max(1, Math.min(31, Number(this.cycleStartDay || 1)));

                let start;
                let end;

                if (startDay === 1) {
                    start = new Date(y, m - 1, 1);
                    end = new Date(y, m - 1, this.daysInMonth(y, m - 1));
                } else {
                    const currentStart = Math.min(startDay, this.daysInMonth(y, m - 1));
                    if (d >= currentStart) {
                        start = new Date(y, m - 1, currentStart);
                        const nextYear = m === 12 ? y + 1 : y;
                        const nextMonthIdx = m === 12 ? 0 : m;
                        const nextStart = new Date(nextYear, nextMonthIdx, Math.min(startDay, this.daysInMonth(nextYear, nextMonthIdx)));
                        end = new Date(nextStart.getFullYear(), nextStart.getMonth(), nextStart.getDate() - 1);
                    } else {
                        const prevYear = m === 1 ? y - 1 : y;
                        const prevMonthIdx = m === 1 ? 11 : m - 2;
                        start = new Date(prevYear, prevMonthIdx, Math.min(startDay, this.daysInMonth(prevYear, prevMonthIdx)));
                        const nextStart = new Date(y, m - 1, currentStart);
                        end = new Date(nextStart.getFullYear(), nextStart.getMonth(), nextStart.getDate() - 1);
                    }
                }

                const msPerDay = 86400000;
                const remainingDays = Math.max(1, Math.round((end - today) / msPerDay) + 1);
                const startLabel = `${start.getDate()} ${this.months[start.getMonth()]}`;
                const endLabel = `${end.getDate()} ${this.months[end.getMonth()]}`;
                const label = start.getFullYear() !== end.getFullYear()
                    ? `${startLabel} ${start.getFullYear()} – ${endLabel} ${end.getFullYear()}`
                    : `${startLabel} – ${endLabel}`;

                return { label, remainingDays };
            },

            get dynamicDailyPreview() {
                const monthly = Number(this.monthlyRaw || 0);
                if (monthly <= 0) {
                    return null;
                }
                const spentBasis = Number(this.cycleStartDay) === Number(this.savedCycleStartDay)
                    ? this.spentBeforeToday
                    : 0;
                const remainingBeforeToday = Math.max(0, monthly - spentBasis);
                return Math.round(remainingBeforeToday / Math.max(1, this.cycleInfo.remainingDays));
            }
        }"
        class="space-y-4"
    >
        <!-- Header -->
        <header>
            <p class="text-xs font-semibold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">FinanceKu</p>
            <h1 class="mt-0.5 text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Pengaturan Budget</h1>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Atur batas pengeluaran bulanan, mingguan, atau harian sesuai kebutuhan. Kosongkan periode yang tidak ingin diaktifkan.
            </p>
        </header>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('budgets.store') }}"
            @submit="submitting = true"
            class="space-y-3.5"
        >
            @csrf
            <input type="hidden" name="monthly_amount" :value="monthlyRaw">
            <input type="hidden" name="weekly_amount" :value="weeklyRaw">
            <input type="hidden" name="daily_amount" :value="isDynamicDaily ? '' : dailyRaw">
            <input type="hidden" name="is_dynamic_daily" :value="isDynamicDaily ? '1' : '0'">

            <!-- 1. Budget Bulanan -->
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Budget Bulanan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Batas total pengeluaran per siklus bulanan</p>
                    </div>
                    @if ($monthlyBudget)
                        <button
                            type="submit"
                            form="delete-budget-monthly"
                            class="inline-flex min-h-[44px] items-center rounded-xl px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                        >
                            Hapus Batas
                        </button>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 focus-within:border-emerald-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800/70 dark:focus-within:bg-slate-800">
                    <label for="monthly-budget-input" class="sr-only">Nominal Budget Bulanan</label>
                    <div class="flex items-baseline gap-2">
                        <span class="text-base font-bold text-slate-400 dark:text-slate-500">Rp</span>
                        <input
                            id="monthly-budget-input"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            :value="monthlyFormatted"
                            @input="updateAmount('monthly', $event.target.value); $event.target.value = monthlyFormatted"
                            placeholder="0"
                            class="w-full bg-transparent text-2xl font-bold tracking-tight text-slate-900 tabular-nums placeholder:text-slate-300 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-600"
                        >
                    </div>
                </div>

                <!-- Pilihan Tanggal Mulai Siklus Bulanan (Payday) -->
                <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="flex items-center justify-between gap-2">
                        <label for="cycle-start-day" class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Mulai Siklus Setiap Tanggal
                        </label>
                        <span
                            class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                            x-text="cycleInfo.label"
                        ></span>
                    </div>
                    <select
                        id="cycle-start-day"
                        name="cycle_start_day"
                        x-model.number="cycleStartDay"
                        class="mt-2 block min-h-[44px] w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        @for ($day = 1; $day <= 31; $day++)
                            <option value="{{ $day }}" @selected($initialCycleStartDay === $day)>
                                Tanggal {{ $day }}{{ $day === 1 ? ' (Awal Bulan)' : '' }}
                            </option>
                        @endfor
                    </select>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        Cocok disesuaikan dengan tanggal gajian. Untuk bulan pendek, tanggal 29–31 otomatis mengikuti hari terakhir bulan.
                    </p>
                </div>

                @if (isset($overview['items']['monthly']))
                    @php $mItem = $overview['items']['monthly']; @endphp
                    <p class="mt-2.5 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        Terpakai siklus ini ({{ $mItem['period_range_label'] }}):
                        <strong class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($mItem['spent'], 0, ',', '.') }}</strong>
                        ({{ $mItem['percentage'] }}%)
                    </p>
                @endif
            </section>

            <!-- 2. Budget Mingguan -->
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Budget Mingguan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Opsional — batas pengeluaran Senin s/d Minggu</p>
                    </div>
                    @if ($weeklyBudget)
                        <button
                            type="submit"
                            form="delete-budget-weekly"
                            class="inline-flex min-h-[44px] items-center rounded-xl px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                        >
                            Hapus Batas
                        </button>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 focus-within:border-emerald-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800/70 dark:focus-within:bg-slate-800">
                    <label for="weekly-budget-input" class="sr-only">Nominal Budget Mingguan</label>
                    <div class="flex items-baseline gap-2">
                        <span class="text-base font-bold text-slate-400 dark:text-slate-500">Rp</span>
                        <input
                            id="weekly-budget-input"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            :value="weeklyFormatted"
                            @input="updateAmount('weekly', $event.target.value); $event.target.value = weeklyFormatted"
                            placeholder="0"
                            class="w-full bg-transparent text-2xl font-bold tracking-tight text-slate-900 tabular-nums placeholder:text-slate-300 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-600"
                        >
                    </div>
                </div>

                @if (isset($overview['items']['weekly']))
                    @php $wItem = $overview['items']['weekly']; @endphp
                    <p class="mt-2 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                        Terpakai minggu ini:
                        <strong class="font-semibold text-slate-700 dark:text-slate-200">Rp {{ number_format($wItem['spent'], 0, ',', '.') }}</strong>
                        ({{ $wItem['percentage'] }}%)
                    </p>
                @endif
            </section>

            <!-- 3. Budget Harian & Mode Dinamis -->
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Budget Harian</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Batas pengeluaran per hari (manual atau dinamis)</p>
                    </div>
                    @if ($dailyBudget)
                        <button
                            type="submit"
                            form="delete-budget-daily"
                            class="inline-flex min-h-[44px] items-center rounded-xl px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                        >
                            Hapus Batas
                        </button>
                    @endif
                </div>

                <!-- Toggle Switch Mode Budget Harian Dinamis -->
                <div class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800/70">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Mode Budget Harian Dinamis</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Otomatis membagi sisa budget bulanan ke sisa hari siklus aktif</p>
                    </div>
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="isDynamicDaily.toString()"
                        aria-label="Aktifkan Mode Budget Harian Dinamis"
                        @click="isDynamicDaily = !isDynamicDaily"
                        :class="isDynamicDaily ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-600'"
                        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer items-center rounded-full transition-colors focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none dark:focus:ring-offset-slate-900"
                    >
                        <span
                            :class="isDynamicDaily ? 'translate-x-6' : 'translate-x-1'"
                            class="inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition-transform"
                        ></span>
                    </button>
                </div>

                <!-- Input Budget Harian Manual -->
                <div
                    :class="isDynamicDaily
                        ? 'border-slate-200 bg-slate-100/80 opacity-60 dark:border-slate-800 dark:bg-slate-800/40'
                        : 'border-slate-200 bg-slate-50/70 focus-within:border-emerald-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800/70 dark:focus-within:bg-slate-800'"
                    class="mt-3 rounded-xl border px-3.5 py-2.5 transition"
                >
                    <label for="daily-budget-input" class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        Batas Harian Manual
                    </label>
                    <div class="mt-0.5 flex items-baseline gap-2">
                        <span class="text-base font-bold text-slate-400 dark:text-slate-500">Rp</span>
                        <input
                            id="daily-budget-input"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            :disabled="isDynamicDaily"
                            :value="dailyFormatted"
                            @input="updateAmount('daily', $event.target.value); $event.target.value = dailyFormatted"
                            placeholder="0"
                            class="w-full bg-transparent text-2xl font-bold tracking-tight text-slate-900 tabular-nums placeholder:text-slate-300 focus:outline-none disabled:cursor-not-allowed dark:text-slate-100 dark:placeholder:text-slate-600"
                        >
                    </div>
                </div>

                <!-- Pratinjau Otomatis Mode Dinamis -->
                <div
                    x-show="isDynamicDaily"
                    x-transition
                    x-cloak
                    class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-3 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200"
                >
                    <template x-if="dynamicDailyPreview !== null">
                        <div>
                            <p class="font-semibold tabular-nums">
                                Pratinjau jatah hari ini:
                                <span class="text-emerald-700 dark:text-emerald-300" x-text="'Rp ' + formatThousands(dynamicDailyPreview)"></span>
                            </p>
                            <p class="mt-1 text-[11px] text-emerald-700/90 dark:text-emerald-300/80">
                                Siklus <span class="font-semibold" x-text="cycleInfo.label"></span>
                                (<span class="font-semibold" x-text="cycleInfo.remainingDays"></span> hari tersisa).
                                <span x-show="Number(cycleStartDay) !== Number(savedCycleStartDay)">
                                    Simpan untuk menghitung ulang dengan pengeluaran siklus baru.
                                </span>
                            </p>
                        </div>
                    </template>
                    <template x-if="dynamicDailyPreview === null">
                        <p class="font-medium text-amber-800 dark:text-amber-300">
                            Isi <strong>Budget Bulanan</strong> di atas terlebih dahulu agar jatah harian dinamis dapat dihitung otomatis.
                        </p>
                    </template>
                </div>
            </section>

            <!-- Tombol Simpan -->
            <button
                type="submit"
                :disabled="submitting"
                class="flex min-h-[48px] w-full items-center justify-center rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-slate-950"
            >
                <span x-show="!submitting">Simpan Pengaturan Budget</span>
                <span x-show="submitting" x-cloak>Menyimpan...</span>
            </button>
        </form>

        <!-- Form Terpisah untuk Reset/Hapus Masing-Masing Periode -->
        <form id="delete-budget-monthly" method="POST" action="{{ route('budgets.destroy', 'monthly') }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
        <form id="delete-budget-weekly" method="POST" action="{{ route('budgets.destroy', 'weekly') }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
        <form id="delete-budget-daily" method="POST" action="{{ route('budgets.destroy', 'daily') }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
