<?php

use App\Exports\TransactionsExport;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests cannot access report and export routes', function (): void {
    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->get(route('reports.export.pdf'))->assertRedirect(route('login'));
    $this->get(route('reports.export.excel'))->assertRedirect(route('login'));
    $this->get(route('reports.export.csv'))->assertRedirect(route('login'));
});

test('report page renders presets, empty state, and blocks exports when period has no transactions', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('reports.index', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertSee('Laporan &amp; Ekspor', false)
        ->assertSee('Minggu Ini')
        ->assertSee('Bulan Ini')
        ->assertSee('Bulan Lalu')
        ->assertSee('Rentang Kustom')
        ->assertSee('Tidak ada transaksi pada periode ini')
        ->assertSee('disabled');

    $params = ['start_date' => '2026-11-01', 'end_date' => '2026-11-30'];

    $this->actingAs($user)
        ->get(route('reports.export.pdf', $params))
        ->assertRedirect(route('reports.index', $params))
        ->assertSessionHas('error');

    $this->actingAs($user)
        ->get(route('reports.export.excel', $params))
        ->assertRedirect(route('reports.index', $params))
        ->assertSessionHas('error');

    $this->actingAs($user)
        ->get(route('reports.export.csv', $params))
        ->assertRedirect(route('reports.index', $params))
        ->assertSessionHas('error');
});

test('report filter validates that end_date is not before start_date', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('reports.index'))
        ->get(route('reports.index', [
            'start_date' => '2026-11-30',
            'end_date' => '2026-11-01',
        ]))
        ->assertRedirect(route('reports.index'))
        ->assertSessionHasErrors('end_date');
});

test('report service calculates totals, category breakdown, and budget comparison accurately', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00'));

    try {
        $user = User::factory()->create();
        $food = Category::factory()->expense()->create(['name' => 'Makan & Minum']);
        $transport = Category::factory()->expense()->create(['name' => 'Transportasi']);
        $salary = Category::factory()->income()->create(['name' => 'Gaji']);

        Budget::factory()->create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'amount' => 1000000,
            'is_dynamic' => false,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]);

        // Inside period
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'type' => 'income',
            'amount' => 2000000,
            'note' => 'Gaji November',
            'transaction_date' => '2026-11-01 09:00:00',
        ]);
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => 'expense',
            'amount' => 300000,
            'note' => 'Makan bulanan',
            'transaction_date' => '2026-11-05 12:00:00',
        ]);
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $transport->id,
            'type' => 'expense',
            'amount' => 100000,
            'note' => 'Bensin',
            'transaction_date' => '2026-11-10 08:30:00',
        ]);

        // Outside period (must be excluded)
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'type' => 'expense',
            'amount' => 500000,
            'note' => 'Bulan sebelumnya',
            'transaction_date' => '2026-10-15 12:00:00',
        ]);

        $report = app(ReportService::class)->generateReport($user, '2026-11-01', '2026-11-30');

        expect($report['summary']['total_income'])->toBe(2000000.0)
            ->and($report['summary']['total_expense'])->toBe(400000.0)
            ->and($report['summary']['net_cashflow'])->toBe(1600000.0)
            ->and($report['summary']['transaction_count'])->toBe(3)
            ->and($report['expense_by_category'])->toHaveCount(2)
            ->and($report['expense_by_category'][0]['category_name'])->toBe('Makan & Minum')
            ->and($report['expense_by_category'][0]['percentage'])->toBe(75.0)
            ->and($report['expense_by_category'][1]['category_name'])->toBe('Transportasi')
            ->and($report['expense_by_category'][1]['percentage'])->toBe(25.0)
            ->and($report['budget_comparison']['available'])->toBeTrue()
            ->and($report['budget_comparison']['limit'])->toBe(1000000.0)
            ->and($report['budget_comparison']['difference'])->toBe(600000.0)
            ->and($report['budget_comparison']['status'])->toBe('safe');

        $export = new TransactionsExport($report['transactions']);
        expect($export->headings())->toBe(['Tanggal', 'Waktu', 'Tipe', 'Kategori', 'Catatan', 'Nominal'])
            ->and($export->map($report['transactions']->first()))->toBe([
                '2026-11-01',
                '09:00',
                'Pemasukan',
                'Gaji',
                'Gaji November',
                2000000.0,
            ]);
    } finally {
        Carbon::setTestNow();
    }
});

test('authenticated user can preview and download pdf, excel, and csv reports with dynamic filenames', function (): void {
    $user = User::factory()->create(['name' => 'Pengguna FinanceKu']);
    $food = Category::factory()->expense()->create(['name' => 'Makan & Minum']);
    $salary = Category::factory()->income()->create(['name' => 'Gaji']);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $salary->id,
        'type' => 'income',
        'amount' => 3000000,
        'note' => 'Gaji',
        'transaction_date' => '2026-11-01 09:00:00',
    ]);
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => 50000,
        'note' => 'Makan siang',
        'transaction_date' => '2026-11-12 12:30:00',
    ]);

    $params = ['start_date' => '2026-11-01', 'end_date' => '2026-11-30'];

    $this->actingAs($user)
        ->get(route('reports.index', $params))
        ->assertOk()
        ->assertSee('2 transaksi')
        ->assertSee('+Rp 3.000.000')
        ->assertSee('-Rp 50.000')
        ->assertSee('Unduh PDF')
        ->assertSee('Unduh Excel (.xlsx)')
        ->assertSee('Unduh CSV (.csv)');

    // Excel (.xlsx) download
    $excelResponse = $this->actingAs($user)->get(route('reports.export.excel', $params));
    $excelResponse->assertOk();
    expect($excelResponse->headers->get('content-disposition'))
        ->toContain('FinanceKu-Laporan-2026-11-01_sd_2026-11-30.xlsx');

    // CSV (.csv) download
    $csvResponse = $this->actingAs($user)->get(route('reports.export.csv', $params));
    $csvResponse->assertOk();
    expect($csvResponse->headers->get('content-disposition'))
        ->toContain('FinanceKu-Laporan-2026-11-01_sd_2026-11-30.csv');

    // PDF (.pdf) download
    $pdfResponse = $this->actingAs($user)->get(route('reports.export.pdf', $params));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-disposition'))
        ->toContain('FinanceKu-Laporan-2026-11-01_sd_2026-11-30.pdf')
        ->and($pdfResponse->getContent())->toStartWith('%PDF-');
});

test('report budget comparison treats a single cross-month custom payday cycle as one month', function (): void {
    $user = User::factory()->create();
    $food = Category::factory()->expense()->create(['name' => 'Makan & Minum']);

    Budget::factory()->create([
        'user_id' => $user->id,
        'period_type' => 'monthly',
        'amount' => 1000000,
        'is_dynamic' => false,
        'cycle_start_day' => 29,
        'start_date' => '2026-11-29',
        'end_date' => '2026-12-28',
    ]);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => 9800,
        'transaction_date' => '2026-11-30 11:55:00',
    ]);

    $service = app(ReportService::class);

    // Single custom cycle crossing Nov -> Des must be 1 month (Rp 1.000.000, NOT Rp 2.000.000)
    $singleCycleReport = $service->generateReport($user, '2026-11-29', '2026-12-28');
    expect($singleCycleReport['budget_comparison']['label'])->toBe('Budget Bulanan')
        ->and($singleCycleReport['budget_comparison']['limit'])->toBe(1000000.0)
        ->and($singleCycleReport['budget_comparison']['difference'])->toBe(990200.0)
        ->and($singleCycleReport['budget_comparison']['percentage'])->toBe(1.0);

    // Two full custom cycles (29 Nov - 28 Jan) must count as 2 months (Rp 2.000.000)
    $twoCyclesReport = $service->generateReport($user, '2026-11-29', '2027-01-28');
    expect($twoCyclesReport['budget_comparison']['label'])->toBe('Budget Bulanan (2 bulan)')
        ->and($twoCyclesReport['budget_comparison']['limit'])->toBe(2000000.0);
});
