<?php

use App\Models\AdminAuditLog;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('admin login redirects to admin dashboard, records last login, and separates admin from user routes', function (): void {
    $admin = User::factory()->admin()->create([
        'email' => 'superadmin@financeku.test',
        'password' => 'secret1234',
    ]);

    $this->post(route('login.store'), [
        'email' => 'superadmin@financeku.test',
        'password' => 'secret1234',
    ])->assertRedirect(route('admin.dashboard'));

    $admin->refresh();
    expect($admin->last_login_at)->not->toBeNull();

    // Admin visiting login or personal finance root is directed to Admin Console
    $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
    $this->actingAs($admin)->get(route('home'))->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Admin Console')
        ->assertSee('Dashboard Admin')
        ->assertDontSee('Kategori Baru')
        ->assertSee('h-dvh')
        ->assertSee('lg:pl-68');
});

test('regular users receive 403 on admin routes', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.monitoring.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.audit-logs.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.profile.edit'))->assertForbidden();
});

test('inactive users are blocked from logging in or staying logged in', function (): void {
    // Inactive account cannot log in
    $inactiveUser = User::factory()->inactive()->create([
        'email' => 'blocked@financeku.test',
        'password' => 'password123',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'blocked@financeku.test',
            'password' => 'password123',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    // Active session deactivated mid-session is logged out by active middleware
    $this->actingAs($inactiveUser)
        ->get(route('home'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('multi-user data isolation keeps transactions, budgets, and reports strictly private per user', function (): void {
    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob']);
    $food = Category::factory()->expense()->create(['name' => 'Makan & Minum']);

    $aliceTx = Transaction::factory()->create([
        'user_id' => $alice->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => 120000,
        'note' => 'Belanja Rahasia Alice',
        'transaction_date' => now(),
    ]);

    $bobTx = Transaction::factory()->create([
        'user_id' => $bob->id,
        'category_id' => $food->id,
        'type' => 'expense',
        'amount' => 35000,
        'note' => 'Kopi Bob',
        'transaction_date' => now(),
    ]);

    Budget::factory()->create([
        'user_id' => $alice->id,
        'period_type' => 'monthly',
        'amount' => 2000000,
    ]);

    // Bob only sees his own transactions and does not see Alice's budget or transactions
    $this->actingAs($bob)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Kopi Bob')
        ->assertDontSee('Belanja Rahasia Alice')
        ->assertSee('Atur Budget Sekarang');

    $this->actingAs($bob)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Kopi Bob')
        ->assertDontSee('Belanja Rahasia Alice');

    // Bob cannot edit, update, or delete Alice's transaction
    $this->actingAs($bob)->get(route('transactions.edit', $aliceTx))->assertForbidden();
    $this->actingAs($bob)->put(route('transactions.update', $aliceTx), [
        'type' => 'expense',
        'category_id' => $food->id,
        'amount' => '1000',
        'transaction_date' => now()->format('Y-m-d\TH:i'),
    ])->assertForbidden();
    $this->actingAs($bob)->delete(route('transactions.destroy', $aliceTx))->assertForbidden();

    expect(Transaction::find($aliceTx->id))->not->toBeNull()
        ->and(Transaction::find($bobTx->id))->not->toBeNull();
});

test('admin can create, edit, toggle, and safely delete master categories with audit logging', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    // Create new category
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Kesehatan',
            'type' => 'expense',
            'icon' => 'heart',
            'color' => 'bg-rose-100 text-rose-600',
            'sort_order' => 10,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $category = Category::where('name', 'Kesehatan')->firstOrFail();
    expect($category->icon)->toBe('heart')
        ->and($category->is_active)->toBeTrue()
        ->and(AdminAuditLog::where('action', 'category.created')->where('target_id', $category->id)->exists())->toBeTrue();

    // Edit category
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Kesehatan & Obat',
            'type' => 'expense',
            'icon' => 'heart',
            'color' => 'bg-teal-100 text-teal-600',
            'sort_order' => 5,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $category->refresh();
    expect($category->name)->toBe('Kesehatan & Obat')
        ->and($category->color)->toBe('bg-teal-100 text-teal-600');

    // Attach a transaction -> deletion must be blocked and type change rejected
    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'type' => 'expense',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.categories.index'))
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('error');

    expect(Category::find($category->id))->not->toBeNull();

    $this->actingAs($admin)
        ->from(route('admin.categories.edit', $category))
        ->put(route('admin.categories.update', $category), [
            'name' => 'Kesehatan & Obat',
            'type' => 'income',
            'icon' => 'heart',
            'color' => 'bg-teal-100 text-teal-600',
            'sort_order' => 5,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.edit', $category))
        ->assertSessionHasErrors('type');

    // Toggle inactive -> regular user cannot create new transaction with inactive category
    $this->actingAs($admin)
        ->patch(route('admin.categories.toggle', $category))
        ->assertRedirect();

    $category->refresh();
    expect($category->is_active)->toBeFalse();

    $this->actingAs($user)
        ->from(route('home'))
        ->post(route('transactions.store'), [
            'type' => 'expense',
            'category_id' => $category->id,
            'amount' => '25000',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('category_id');

    // Unused category can be deleted cleanly
    $unused = Category::factory()->income()->create(['name' => 'Kategori Sementara']);

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $unused))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect(Category::find($unused->id))->toBeNull()
        ->and(AdminAuditLog::where('action', 'category.deleted')->where('target_id', $unused->id)->exists())->toBeTrue();
});

test('admin can manage users with self-protection, password reset, and audit logs', function (): void {
    $admin = User::factory()->admin()->create();

    // Create a new user
    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Dina Putri',
            'email' => 'dina@financeku.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'user',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $managedUser = User::where('email', 'dina@financeku.test')->firstOrFail();
    expect($managedUser->isRegularUser())->toBeTrue()
        ->and($managedUser->is_active)->toBeTrue()
        ->and(Hash::check('rahasia123', $managedUser->password))->toBeTrue();

    // Edit user & reset password
    $this->actingAs($admin)
        ->put(route('admin.users.update', $managedUser), [
            'name' => 'Dina P.',
            'email' => 'dina@financeku.test',
            'password' => 'barusekali99',
            'password_confirmation' => 'barusekali99',
            'role' => 'user',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $managedUser->refresh();
    expect($managedUser->name)->toBe('Dina P.')
        ->and(Hash::check('barusekali99', $managedUser->password))->toBeTrue();

    // Toggle inactive
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle', $managedUser))
        ->assertRedirect();

    expect($managedUser->refresh()->is_active)->toBeFalse();

    // Admin cannot deactivate, demote, or delete themselves
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle', $admin))
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
            'is_active' => '1',
        ])
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertSessionHas('error');

    expect($admin->refresh()->isAdmin())->toBeTrue()
        ->and($admin->is_active)->toBeTrue();

    // Deleting managed user succeeds and records audit log
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $managedUser))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    expect(User::find($managedUser->id))->toBeNull()
        ->and(AdminAuditLog::where('action', 'user.deleted')->where('target_id', $managedUser->id)->exists())->toBeTrue();
});

test('admin can view global monitoring, audit logs, and update own profile and password', function (): void {
    $admin = User::factory()->admin()->create([
        'name' => 'Admin Utama',
        'email' => 'admin@financeku.test',
        'password' => 'oldpass123',
    ]);
    $user = User::factory()->create(['name' => 'Raka']);
    $category = Category::factory()->expense()->create(['name' => 'Belanja']);

    Transaction::factory()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'type' => 'expense',
        'amount' => 75000,
        'note' => 'Belanja Mingguan Raka',
        'transaction_date' => now(),
    ]);

    // Dashboard renders interactive donut chart for top categories
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Donut chart kategori terpopuler')
        ->assertSee('Belanja')
        ->assertSee('100%');

    // Global monitoring (read-only)
    $this->actingAs($admin)
        ->get(route('admin.monitoring.index'))
        ->assertOk()
        ->assertSee('Monitoring Transaksi &amp; Statistik Global', false)
        ->assertSee('Raka')
        ->assertSee('Belanja Mingguan Raka')
        ->assertSee('Rp75.000');

    // Update profile
    $this->actingAs($admin)
        ->put(route('admin.profile.update'), [
            'name' => 'Admin Senior',
            'email' => 'admin.senior@financeku.test',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('success');

    $admin->refresh();
    expect($admin->name)->toBe('Admin Senior')
        ->and($admin->email)->toBe('admin.senior@financeku.test');

    // Wrong current password rejected
    $this->actingAs($admin)
        ->from(route('admin.profile.edit'))
        ->put(route('admin.profile.password'), [
            'current_password' => 'wrongpass',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHasErrors('current_password');

    // Valid password change succeeds
    $this->actingAs($admin)
        ->put(route('admin.profile.password'), [
            'current_password' => 'oldpass123',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])
        ->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('success');

    expect(Hash::check('newpass1234', $admin->refresh()->password))->toBeTrue();

    // Audit log page displays recorded profile actions
    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('Ubah Profil Admin')
        ->assertSee('Ganti Password Admin');
});
