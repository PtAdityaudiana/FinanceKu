<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('pwa manifest, icons, service worker, offline page, and deployment guide exist and are valid', function (): void {
    $manifestPath = public_path('manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray()
        ->and($manifest['name'])->toBe('FinanceKu')
        ->and($manifest['short_name'])->toBe('FinanceKu')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['orientation'])->toBe('portrait')
        ->and($manifest['theme_color'])->toBe('#059669');

    $icons = [
        public_path('icons/icon-192x192.png') => [192, 192],
        public_path('icons/icon-512x512.png') => [512, 512],
        public_path('icons/apple-touch-icon-180x180.png') => [180, 180],
    ];

    foreach ($icons as $path => [$expectedWidth, $expectedHeight]) {
        expect(file_exists($path))->toBeTrue();
        $size = getimagesize($path);
        expect($size)->not->toBeFalse()
            ->and($size[0])->toBe($expectedWidth)
            ->and($size[1])->toBe($expectedHeight);
    }

    $swContent = (string) file_get_contents(public_path('sw.js'));
    expect($swContent)
        ->toContain("request.method !== 'GET'")
        ->toContain('/reports/export')
        ->toContain('/offline.html')
        ->toContain('/build/');

    $offlineContent = (string) file_get_contents(public_path('offline.html'));
    expect($offlineContent)
        ->toContain('Coba Lagi')
        ->toContain('viewport-fit=cover');

    expect(file_exists(base_path('DEPLOYMENT.md')))->toBeTrue();
    $deploymentDoc = (string) file_get_contents(base_path('DEPLOYMENT.md'));
    expect($deploymentDoc)
        ->toContain('APP_ENV=production')
        ->toContain('APP_DEBUG=false')
        ->toContain('SESSION_SECURE_COOKIE=true')
        ->toContain('php artisan migrate --force')
        ->toContain('php artisan optimize');
});

test('app and guest layouts include pwa meta tags, safe area support, and tabular-nums', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('viewport-fit=cover', false)
        ->assertSee('rel="manifest"', false)
        ->assertSee('apple-touch-icon-180x180.png', false)
        ->assertSee('apple-mobile-web-app-capable', false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('viewport-fit=cover', false)
        ->assertSee('rel="manifest"', false)
        ->assertSee('apple-touch-icon-180x180.png', false)
        ->assertSee('pb-[env(safe-area-inset-bottom)]', false)
        ->assertSee('tabular-nums', false)
        ->assertSee('beforeinstallprompt', false);
});

test('transactions table has indexes on transaction_date and composite type plus transaction_date', function (): void {
    $indexes = Schema::getIndexes('transactions');
    $indexedColumnSets = array_map(fn (array $index): array => $index['columns'], $indexes);

    expect($indexedColumnSets)->toContain(['transaction_date'])
        ->and($indexedColumnSets)->toContain(['type', 'transaction_date']);
});

test('all application routes enforce single-user auth and disallow public registration', function (): void {
    expect(Route::has('register'))->toBeFalse();

    $protectedRouteNames = [
        'home',
        'transactions.index',
        'budgets.index',
        'reports.index',
        'reports.export.pdf',
        'reports.export.excel',
        'reports.export.csv',
    ];

    foreach ($protectedRouteNames as $name) {
        $route = Route::getRoutes()->getByName($name);
        expect($route)->not->toBeNull()
            ->and($route->gatherMiddleware())->toContain('auth');
    }
});

test('dark mode 2-mode toggle, anti-fouc init script, and dark styling are configured across views and assets', function (): void {
    $cssContent = (string) file_get_contents(resource_path('css/app.css'));
    expect($cssContent)
        ->toContain('@custom-variant dark')
        ->toContain('color-scheme: dark');

    $offlineContent = (string) file_get_contents(public_path('offline.html'));
    expect($offlineContent)
        ->toContain('prefers-color-scheme: dark');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('financeku_theme', false)
        ->assertSee('$store.theme.toggle()', false)
        ->assertSee('dark:bg-slate-950', false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('financeku_theme', false)
        ->assertSee('$store.theme.toggle()', false)
        ->assertSee('dark:bg-slate-950', false)
        ->assertSee('dark:bg-slate-900', false);
});
