<?php

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests cannot access budget endpoints', function (): void {
    $this->get(route('budgets.index'))->assertRedirect(route('login'));
    $this->post(route('budgets.store'), [])->assertRedirect(route('login'));
    $this->delete(route('budgets.destroy', 'monthly'))->assertRedirect(route('login'));
});

test('authenticated user can view budget page and navigation includes budget menu', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('budgets.index'))
        ->assertOk()
        ->assertSee('Pengaturan Budget')
        ->assertSee('Mode Budget Harian Dinamis')
        ->assertSee('inputmode="numeric"', false)
        ->assertSee(route('budgets.index'));
});

test('user can save and update monthly, weekly, and manual daily budgets without duplicates', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00'));

    try {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('budgets.store'), [
                'monthly_amount' => '3000000',
                'weekly_amount' => '800000',
                'daily_amount' => '100000',
                'is_dynamic_daily' => '0',
            ])
            ->assertRedirect(route('budgets.index'))
            ->assertSessionHas('success', 'Pengaturan budget berhasil disimpan.');

        expect(Budget::forUser($user)->count())->toBe(3);

        // Update existing values (updateOrCreate) and clear weekly
        $this->actingAs($user)
            ->post(route('budgets.store'), [
                'monthly_amount' => '3500000',
                'weekly_amount' => '',
                'daily_amount' => '120000',
                'is_dynamic_daily' => '0',
            ])
            ->assertRedirect(route('budgets.index'));

        expect(Budget::forUser($user)->count())->toBe(2)
            ->and(Budget::forUser($user)->where('period_type', 'monthly')->first()->amount)->toBe('3500000.00')
            ->and(Budget::forUser($user)->where('period_type', 'daily')->first()->amount)->toBe('120000.00')
            ->and(Budget::forUser($user)->where('period_type', 'daily')->first()->is_dynamic)->toBeFalse()
            ->and(Budget::forUser($user)->where('period_type', 'weekly')->exists())->toBeFalse();
    } finally {
        Carbon::setTestNow();
    }
});

test('dynamic daily mode requires monthly budget and saves is_dynamic flag', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('budgets.index'))
        ->post(route('budgets.store'), [
            'monthly_amount' => '',
            'is_dynamic_daily' => '1',
        ])
        ->assertRedirect(route('budgets.index'))
        ->assertSessionHasErrors('monthly_amount');

    $this->actingAs($user)
        ->post(route('budgets.store'), [
            'monthly_amount' => '3000000',
            'is_dynamic_daily' => '1',
        ])
        ->assertRedirect(route('budgets.index'))
        ->assertSessionHas('success');

    $daily = Budget::forUser($user)->where('period_type', 'daily')->first();

    expect($daily)->not->toBeNull()
        ->and($daily->is_dynamic)->toBeTrue();
});

test('user can delete individual budget periods and deleting monthly removes dynamic daily', function (): void {
    $user = User::factory()->create();

    Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'monthly', 'amount' => 3000000, 'is_dynamic' => false]);
    Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'weekly', 'amount' => 750000, 'is_dynamic' => false]);
    Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'daily', 'amount' => 0, 'is_dynamic' => true]);

    $this->actingAs($user)
        ->delete(route('budgets.destroy', 'weekly'))
        ->assertRedirect(route('budgets.index'))
        ->assertSessionHas('success', 'Batas budget Mingguan berhasil dihapus.');

    expect(Budget::forUser($user)->where('period_type', 'weekly')->exists())->toBeFalse()
        ->and(Budget::forUser($user)->where('period_type', 'monthly')->exists())->toBeTrue()
        ->and(Budget::forUser($user)->where('period_type', 'daily')->exists())->toBeTrue();

    $this->actingAs($user)
        ->delete(route('budgets.destroy', 'monthly'))
        ->assertRedirect(route('budgets.index'))
        ->assertSessionHas('success', 'Batas budget Bulanan berhasil dihapus.');

    expect(Budget::forUser($user)->count())->toBe(0);
});

test('budget service calculates dynamic daily budget accurately and tracks safe, warning, and exceeded statuses', function (): void {
    // 2026-11-21: November has 30 days => remaining days inclusive = 30 - 21 + 1 = 10 days.
    Carbon::setTestNow(Carbon::parse('2026-11-21 12:00:00'));

    try {
        $user = User::factory()->create();
        $expenseCategory = Category::factory()->expense()->create();
        $incomeCategory = Category::factory()->income()->create();

        Budget::factory()->create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'amount' => 3000000,
            'is_dynamic' => false,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]);
        Budget::factory()->create([
            'user_id' => $user->id,
            'period_type' => 'daily',
            'amount' => 0,
            'is_dynamic' => true,
            'start_date' => '2026-11-21',
            'end_date' => '2026-11-21',
        ]);

        // Spent before today this month: 1.500.000 (so dynamic daily limit = (3.000.000 - 1.500.000) / 10 = 150.000)
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 1500000,
            'transaction_date' => '2026-11-10 10:00:00',
        ]);
        // Income must not affect expense totals
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $incomeCategory->id,
            'type' => 'income',
            'amount' => 5000000,
            'transaction_date' => '2026-11-21 08:00:00',
        ]);

        $service = app(BudgetService::class);

        // Safe: spend 50.000 today (33.3% of 150.000)
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 50000,
            'transaction_date' => '2026-11-21 09:00:00',
        ]);

        $safeOverview = $service->getBudgetOverview($user);
        expect($safeOverview['items']['daily']['limit'])->toBe(150000.0)
            ->and($safeOverview['items']['daily']['spent'])->toBe(50000.0)
            ->and($safeOverview['items']['daily']['remaining'])->toBe(100000.0)
            ->and($safeOverview['items']['daily']['status'])->toBe('safe')
            ->and($safeOverview['items']['daily']['is_dynamic'])->toBeTrue()
            ->and($safeOverview['exceeded_alerts'])->toBeEmpty();

        // Warning: spend another 75.000 today (total 125.000 => 83.3% of 150.000, limit stays 150.000!)
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 75000,
            'transaction_date' => '2026-11-21 11:00:00',
        ]);

        $warningOverview = $service->getBudgetOverview($user);
        expect($warningOverview['items']['daily']['limit'])->toBe(150000.0)
            ->and($warningOverview['items']['daily']['spent'])->toBe(125000.0)
            ->and($warningOverview['items']['daily']['remaining'])->toBe(25000.0)
            ->and($warningOverview['items']['daily']['status'])->toBe('warning');

        // Exceeded: spend another 40.000 today (total 165.000 => over by 15.000)
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 40000,
            'transaction_date' => '2026-11-21 13:00:00',
        ]);

        $exceededOverview = $service->getBudgetOverview($user);
        expect($exceededOverview['items']['daily']['limit'])->toBe(150000.0)
            ->and($exceededOverview['items']['daily']['remaining'])->toBe(-15000.0)
            ->and($exceededOverview['items']['daily']['over_amount'])->toBe(15000.0)
            ->and($exceededOverview['items']['daily']['status'])->toBe('exceeded')
            ->and($exceededOverview['exceeded_alerts'])->toContain('Pengeluaran hari ini sudah melebihi batas Rp15.000');
    } finally {
        Carbon::setTestNow();
    }
});

test('dynamic daily limit clamps to zero safely when monthly budget was already exhausted before today', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

    try {
        $user = User::factory()->create();
        $expenseCategory = Category::factory()->expense()->create();

        Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'monthly', 'amount' => 1000000, 'is_dynamic' => false]);
        Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'daily', 'amount' => 0, 'is_dynamic' => true]);

        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 1200000,
            'transaction_date' => '2026-11-15 10:00:00',
        ]);

        $overview = app(BudgetService::class)->getBudgetOverview($user);

        expect($overview['items']['daily']['limit'])->toBe(0.0)
            ->and($overview['items']['daily']['remaining'])->toBe(0.0)
            ->and($overview['items']['daily']['status'])->toBe('warning')
            ->and($overview['items']['monthly']['status'])->toBe('exceeded')
            ->and($overview['exceeded_alerts'])->toContain('Pengeluaran bulan ini sudah melebihi batas Rp200.000');
    } finally {
        Carbon::setTestNow();
    }
});

test('dashboard displays budget empty state when no budgets configured, and active card with exceeded banner when configured', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-21 12:00:00'));

    try {
        $user = User::factory()->create();
        $expenseCategory = Category::factory()->expense()->create();

        // Empty state when no budgets set
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Atur Budget Sekarang')
            ->assertSee(route('budgets.index'));

        // Configure monthly + dynamic daily and exceed today's allowance
        Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'monthly', 'amount' => 1000000, 'is_dynamic' => false]);
        Budget::factory()->create(['user_id' => $user->id, 'period_type' => 'daily', 'amount' => 0, 'is_dynamic' => true]);

        // 10 days remaining => dynamic daily limit = 100.000; spend 115.000 today => over by 15.000
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 115000,
            'transaction_date' => '2026-11-21 11:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Atur Budget Sekarang')
            ->assertSee('Sisa Budget Aktif')
            ->assertSee('Dinamis')
            ->assertSee('Pengeluaran hari ini sudah melebihi batas Rp15.000');
    } finally {
        Carbon::setTestNow();
    }
});

test('user can configure custom monthly cycle start day and validation enforces 1 to 31 range', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00'));

    try {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('budgets.index'))
            ->post(route('budgets.store'), [
                'monthly_amount' => '3000000',
                'cycle_start_day' => '32',
            ])
            ->assertRedirect(route('budgets.index'))
            ->assertSessionHasErrors('cycle_start_day');

        $this->actingAs($user)
            ->post(route('budgets.store'), [
                'monthly_amount' => '3000000',
                'cycle_start_day' => '25',
                'is_dynamic_daily' => '1',
            ])
            ->assertRedirect(route('budgets.index'))
            ->assertSessionHas('success');

        $monthly = Budget::forUser($user)->where('period_type', 'monthly')->first();

        expect($monthly)->not->toBeNull()
            ->and($monthly->cycle_start_day)->toBe(25)
            ->and($monthly->start_date->toDateString())->toBe('2026-11-25')
            ->and($monthly->end_date->toDateString())->toBe('2026-12-24');
    } finally {
        Carbon::setTestNow();
    }
});

test('budget service resolves custom monthly cycle ranges across month, year, and short-month boundaries', function (): void {
    $service = app(BudgetService::class);

    // 30 Nov with payday 25 -> 25 Nov - 24 Des (25 remaining days inclusive)
    $novRange = $service->getMonthlyCycleRange(Carbon::parse('2026-11-30'), 25);
    expect($novRange['start']->toDateString())->toBe('2026-11-25')
        ->and($novRange['end']->toDateString())->toBe('2026-12-24')
        ->and($novRange['label'])->toBe('25 Nov – 24 Des')
        ->and($service->getRemainingDaysInMonth(Carbon::parse('2026-11-30'), 25))->toBe(25);

    // 10 Des with payday 25 -> still 25 Nov - 24 Des (15 remaining days inclusive)
    $decEarlyRange = $service->getMonthlyCycleRange(Carbon::parse('2026-12-10'), 25);
    expect($decEarlyRange['start']->toDateString())->toBe('2026-11-25')
        ->and($decEarlyRange['end']->toDateString())->toBe('2026-12-24')
        ->and($service->getRemainingDaysInMonth(Carbon::parse('2026-12-10'), 25))->toBe(15);

    // 25 Des with payday 25 -> crosses into next year (25 Des 2026 - 24 Jan 2027)
    $yearBoundary = $service->getMonthlyCycleRange(Carbon::parse('2026-12-25'), 25);
    expect($yearBoundary['start']->toDateString())->toBe('2026-12-25')
        ->and($yearBoundary['end']->toDateString())->toBe('2027-01-24')
        ->and($yearBoundary['label'])->toBe('25 Des 2026 – 24 Jan 2027');

    // Short month clamping: payday 31 on 28 Feb 2026 -> 28 Feb - 30 Mar 2026
    $febEndRange = $service->getMonthlyCycleRange(Carbon::parse('2026-02-28'), 31);
    expect($febEndRange['start']->toDateString())->toBe('2026-02-28')
        ->and($febEndRange['end']->toDateString())->toBe('2026-03-30');

    // Short month clamping: payday 31 on 15 Feb 2026 -> 31 Jan - 27 Feb 2026
    $febMidRange = $service->getMonthlyCycleRange(Carbon::parse('2026-02-15'), 31);
    expect($febMidRange['start']->toDateString())->toBe('2026-01-31')
        ->and($febMidRange['end']->toDateString())->toBe('2026-02-27');
});

test('dynamic daily budget and reports respect custom monthly cycle start day', function (): void {
    // Today = 2026-11-30, payday = 25 => active cycle 25 Nov - 24 Des (25 remaining days inclusive)
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00'));

    try {
        $user = User::factory()->create();
        $expenseCategory = Category::factory()->expense()->create();

        Budget::factory()->create([
            'user_id' => $user->id,
            'period_type' => 'monthly',
            'amount' => 3000000,
            'is_dynamic' => false,
            'cycle_start_day' => 25,
            'start_date' => '2026-11-25',
            'end_date' => '2026-12-24',
        ]);
        Budget::factory()->create([
            'user_id' => $user->id,
            'period_type' => 'daily',
            'amount' => 0,
            'is_dynamic' => true,
            'cycle_start_day' => 1,
            'start_date' => '2026-11-30',
            'end_date' => '2026-11-30',
        ]);

        // Expense BEFORE cycle start (20 Nov) MUST be excluded from current cycle!
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 900000,
            'transaction_date' => '2026-11-20 10:00:00',
        ]);

        // Expense INSIDE cycle before today (26 Nov): 500.000
        // Dynamic daily limit = (3.000.000 - 500.000) / 25 = 100.000
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 500000,
            'transaction_date' => '2026-11-26 10:00:00',
        ]);

        // Expense today (30 Nov): 25.000
        Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'amount' => 25000,
            'transaction_date' => '2026-11-30 09:00:00',
        ]);

        $overview = app(BudgetService::class)->getBudgetOverview($user);

        expect($overview['items']['monthly']['spent'])->toBe(525000.0)
            ->and($overview['items']['monthly']['period_range_label'])->toBe('25 Nov – 24 Des')
            ->and($overview['items']['daily']['limit'])->toBe(100000.0)
            ->and($overview['items']['daily']['spent'])->toBe(25000.0)
            ->and($overview['items']['daily']['remaining'])->toBe(75000.0)
            ->and($overview['items']['daily']['status'])->toBe('safe');

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('25 Nov – 24 Des');

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Siklus Budget Aktif (25 Nov – 24 Des)');
    } finally {
        Carbon::setTestNow();
    }
});
