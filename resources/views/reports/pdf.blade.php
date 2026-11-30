<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Laporan Keuangan FinanceKu</title>
        <style>
            @page {
                margin: 22px 24px;
            }
            body {
                font-family: DejaVu Sans, sans-serif;
                font-size: 10.5px;
                color: #1e293b;
                line-height: 1.45;
                margin: 0;
                padding: 0;
            }
            .header-table {
                width: 100%;
                border-collapse: collapse;
                border-bottom: 2px solid #059669;
                padding-bottom: 10px;
                margin-bottom: 16px;
            }
            .header-table td {
                vertical-align: top;
                padding-bottom: 10px;
            }
            .brand {
                font-size: 16px;
                font-weight: bold;
                color: #059669;
                margin: 0 0 3px 0;
            }
            .subtitle {
                font-size: 10px;
                color: #64748b;
                margin: 0;
            }
            .meta {
                text-align: right;
                font-size: 9.5px;
                color: #475569;
            }
            .meta strong {
                color: #0f172a;
            }
            .section-title {
                font-size: 11.5px;
                font-weight: bold;
                color: #0f172a;
                margin: 14px 0 8px 0;
                padding-bottom: 4px;
                border-bottom: 1px solid #e2e8f0;
            }
            .summary-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 12px;
                page-break-inside: avoid;
            }
            .summary-spacer {
                width: 2%;
            }
            .summary-card {
                width: 32%;
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 10px 12px;
                vertical-align: top;
            }
            .summary-label {
                font-size: 8.5px;
                color: #64748b;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                margin-bottom: 4px;
            }
            .summary-value {
                font-size: 13px;
                font-weight: bold;
                margin: 0;
            }
            .text-income {
                color: #059669;
            }
            .text-expense {
                color: #e11d48;
            }
            .text-neutral {
                color: #0f172a;
            }
            .budget-card {
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                background-color: #f8fafc;
                padding: 11px 14px;
                margin-bottom: 14px;
                page-break-inside: avoid;
            }
            .budget-card-safe {
                background-color: #f0fdf4;
                border-color: #bbf7d0;
            }
            .budget-card-warning {
                background-color: #fffbeb;
                border-color: #fde68a;
            }
            .budget-card-exceeded {
                background-color: #fff1f2;
                border-color: #fecdd3;
            }
            .budget-header-table {
                width: 100%;
                border-collapse: collapse;
            }
            .budget-header-table td {
                vertical-align: top;
                padding: 0;
            }
            .budget-eyebrow {
                font-size: 8.5px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                color: #64748b;
                margin: 0 0 3px 0;
            }
            .budget-headline {
                font-size: 13px;
                font-weight: bold;
                color: #0f172a;
                margin: 0;
            }
            .budget-headline-safe {
                color: #047857;
            }
            .budget-headline-warning {
                color: #b45309;
            }
            .budget-headline-exceeded {
                color: #be123c;
            }
            .budget-pill {
                display: inline-block;
                padding: 3px 8px;
                border-radius: 10px;
                font-size: 8px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                background-color: #e2e8f0;
                color: #475569;
            }
            .budget-pill-safe {
                background-color: #dcfce7;
                color: #065f46;
            }
            .budget-pill-warning {
                background-color: #fef3c7;
                color: #92400e;
            }
            .budget-pill-exceeded {
                background-color: #ffe4e6;
                color: #9f1239;
            }
            .progress-track {
                width: 100%;
                height: 7px;
                background-color: #e2e8f0;
                border-radius: 4px;
                margin: 9px 0;
                overflow: hidden;
            }
            .progress-fill {
                height: 7px;
                border-radius: 4px;
                background-color: #10b981;
            }
            .progress-fill-warning {
                background-color: #f59e0b;
            }
            .progress-fill-exceeded {
                background-color: #e11d48;
            }
            .budget-metrics-table {
                width: 100%;
                border-collapse: collapse;
                border-top: 1px solid #e2e8f0;
                margin-top: 2px;
            }
            .budget-metrics-table td {
                width: 33.33%;
                padding-top: 7px;
                vertical-align: top;
            }
            .budget-metric-label {
                font-size: 8.5px;
                color: #64748b;
                margin: 0 0 2px 0;
            }
            .budget-metric-value {
                font-size: 10.5px;
                font-weight: bold;
                color: #0f172a;
                margin: 0;
            }
            .data-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 14px;
            }
            .data-table thead {
                display: table-header-group;
            }
            .data-table tr {
                page-break-inside: avoid;
            }
            .data-table th {
                background-color: #f1f5f9;
                color: #334155;
                font-weight: bold;
                font-size: 9.5px;
                text-align: left;
                padding: 7px 8px;
                border: 1px solid #cbd5e1;
            }
            .data-table td {
                padding: 6px 8px;
                border: 1px solid #e2e8f0;
                font-size: 9.5px;
                vertical-align: top;
            }
            .data-table tbody tr:nth-child(even) {
                background-color: #f8fafc;
            }
            .text-right {
                text-align: right !important;
            }
            .text-center {
                text-align: center !important;
            }
            .badge {
                display: inline-block;
                padding: 2px 6px;
                border-radius: 4px;
                font-size: 8.5px;
                font-weight: bold;
            }
            .badge-income {
                background-color: #d1fae5;
                color: #065f46;
            }
            .badge-expense {
                background-color: #ffe4e6;
                color: #9f1239;
            }
            .footer-note {
                margin-top: 12px;
                font-size: 8.5px;
                color: #94a3b8;
                text-align: right;
            }
        </style>
    </head>
    <body>
        @php
            $summary = $report['summary'];
            $budget = $report['budget_comparison'];
            $netFormatted = ($summary['net_cashflow'] < 0 ? '-' : '') . 'Rp ' . number_format(abs($summary['net_cashflow']), 0, ',', '.');

            $budgetCardClass = match ($budget['status']) {
                'safe' => 'budget-card-safe',
                'warning' => 'budget-card-warning',
                'exceeded' => 'budget-card-exceeded',
                default => '',
            };
            $budgetHeadlineClass = match ($budget['status']) {
                'safe' => 'budget-headline-safe',
                'warning' => 'budget-headline-warning',
                'exceeded' => 'budget-headline-exceeded',
                default => '',
            };
            $budgetPillClass = match ($budget['status']) {
                'safe' => 'budget-pill-safe',
                'warning' => 'budget-pill-warning',
                'exceeded' => 'budget-pill-exceeded',
                default => '',
            };
            $budgetPillLabel = match ($budget['status']) {
                'safe' => 'Aman',
                'warning' => 'Mendekati Batas',
                'exceeded' => 'Melebihi Batas',
                default => 'Belum Diatur',
            };
            $budgetBarClass = match ($budget['status']) {
                'warning' => 'progress-fill-warning',
                'exceeded' => 'progress-fill-exceeded',
                default => '',
            };
            $budgetBarWidth = min(100, max(0, (float) $budget['percentage']));
        @endphp

        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="width: 60%;">
                    <p class="brand">Laporan Keuangan FinanceKu</p>
                    <p class="subtitle">Periode: {{ $report['period_label'] }}</p>
                </td>
                <td class="meta" style="width: 40%;">
                    <div>Akun: <strong>{{ $user->name }}</strong></div>
                    <div>Dicetak: <strong>{{ $printedAt }}</strong></div>
                    <div>Total Transaksi: <strong>{{ $summary['transaction_count'] }}</strong></div>
                </td>
            </tr>
        </table>

        <!-- Kotak Ringkasan -->
        <table class="summary-table">
            <tr>
                <td class="summary-card">
                    <div class="summary-label">Total Pemasukan</div>
                    <p class="summary-value text-income">+Rp {{ number_format($summary['total_income'], 0, ',', '.') }}</p>
                </td>
                <td class="summary-spacer"></td>
                <td class="summary-card">
                    <div class="summary-label">Total Pengeluaran</div>
                    <p class="summary-value text-expense">-Rp {{ number_format($summary['total_expense'], 0, ',', '.') }}</p>
                </td>
                <td class="summary-spacer"></td>
                <td class="summary-card">
                    <div class="summary-label">Saldo Bersih Periode</div>
                    <p class="summary-value {{ $summary['net_cashflow'] < 0 ? 'text-expense' : 'text-neutral' }}">{{ $netFormatted }}</p>
                </td>
            </tr>
        </table>

        <!-- Kartu Status Budget -->
        <div class="budget-card {{ $budgetCardClass }}">
            <table class="budget-header-table">
                <tr>
                    <td style="width: 72%;">
                        <p class="budget-eyebrow">
                            Status Budget{{ $budget['available'] && $budget['label'] ? ' · ' . $budget['label'] : '' }}
                        </p>
                        @if ($budget['available'])
                            <p class="budget-headline {{ $budgetHeadlineClass }}">
                                @if ($budget['status'] === 'exceeded')
                                    Melebihi Batas Rp {{ number_format(abs($budget['difference']), 0, ',', '.') }}
                                @else
                                    Sisa Rp {{ number_format($budget['difference'], 0, ',', '.') }}
                                @endif
                            </p>
                        @else
                            <p class="budget-headline" style="font-size: 11px; color: #475569;">
                                Belum ada batas budget yang diatur
                            </p>
                        @endif
                    </td>
                    <td class="text-right" style="width: 28%;">
                        <span class="budget-pill {{ $budgetPillClass }}">{{ $budgetPillLabel }}</span>
                    </td>
                </tr>
            </table>

            @if ($budget['available'])
                <div class="progress-track">
                    <div class="progress-fill {{ $budgetBarClass }}" style="width: {{ $budgetBarWidth }}%;"></div>
                </div>

                <table class="budget-metrics-table">
                    <tr>
                        <td>
                            <p class="budget-metric-label">Terpakai</p>
                            <p class="budget-metric-value">Rp {{ number_format($budget['spent'], 0, ',', '.') }}</p>
                        </td>
                        <td class="text-center">
                            <p class="budget-metric-label">Batas Budget</p>
                            <p class="budget-metric-value">Rp {{ number_format($budget['limit'], 0, ',', '.') }}</p>
                        </td>
                        <td class="text-right">
                            <p class="budget-metric-label">Persentase Terpakai</p>
                            <p class="budget-metric-value">{{ number_format($budget['percentage'], 1, ',', '.') }}%</p>
                        </td>
                    </tr>
                </table>
            @endif
        </div>

        <!-- Tabel Ringkasan Pengeluaran per Kategori -->
        <div class="section-title">Ringkasan Pengeluaran per Kategori</div>
        @if (count($report['expense_by_category']) > 0)
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 42%;">Kategori</th>
                        <th class="text-center" style="width: 18%;">Jumlah Transaksi</th>
                        <th class="text-right" style="width: 24%;">Total</th>
                        <th class="text-right" style="width: 16%;">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['expense_by_category'] as $categoryRow)
                        <tr>
                            <td>{{ $categoryRow['category_name'] }}</td>
                            <td class="text-center">{{ $categoryRow['transaction_count'] }}</td>
                            <td class="text-right">Rp {{ number_format($categoryRow['total'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($categoryRow['percentage'], 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p style="font-size: 9.5px; color: #64748b; margin: 4px 0 14px 0;">
                Tidak ada transaksi pengeluaran pada periode ini.
            </p>
        @endif

        <!-- Tabel Rincian Seluruh Transaksi -->
        <div class="section-title">Rincian Transaksi ({{ $summary['transaction_count'] }})</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 6%;">No</th>
                    <th style="width: 17%;">Tanggal &amp; Waktu</th>
                    <th style="width: 14%;">Tipe</th>
                    <th style="width: 18%;">Kategori</th>
                    <th style="width: 27%;">Catatan</th>
                    <th class="text-right" style="width: 18%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['transactions'] as $index => $transaction)
                    @php $isIncome = $transaction->type === 'income'; @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td>
                        <td>
                            <span class="badge {{ $isIncome ? 'badge-income' : 'badge-expense' }}">
                                {{ $isIncome ? 'Pemasukan' : 'Pengeluaran' }}
                            </span>
                        </td>
                        <td>{{ $transaction->category?->name ?? '-' }}</td>
                        <td>{{ $transaction->note ?: '-' }}</td>
                        <td class="text-right {{ $isIncome ? 'text-income' : 'text-expense' }}" style="font-weight: bold;">
                            {{ $isIncome ? '+' : '-' }}Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="footer-note">
            Dihasilkan secara otomatis oleh FinanceKu &middot; {{ $printedAt }}
        </div>
    </body>
</html>
