<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#059669">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="FinanceKu">

        <link rel="manifest" href="/manifest.json">
        <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon-180x180.png">
        <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192x192.png">

        <title>@yield('title', config('app.name', 'FinanceKu'))</title>

        <x-theme-init />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased transition-colors dark:bg-slate-950 dark:text-slate-100">
        <div x-data class="mx-auto min-h-screen w-full max-w-md pb-[calc(8.5rem+env(safe-area-inset-bottom))]">
            <x-toast />

            <main class="px-4 pt-5">
                <x-pwa-install-banner />
                @yield('content')
            </main>

            <!-- Floating Action Button (+) -->
            <div class="pointer-events-none fixed inset-x-0 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-30 mx-auto flex max-w-md justify-end px-4">
                <button
                    type="button"
                    @click="$dispatch('open-quick-add')"
                    aria-label="Catat transaksi baru"
                    class="pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-white shadow-lg shadow-emerald-600/35 ring-4 ring-slate-50 transition hover:bg-emerald-700 active:scale-95 dark:ring-slate-950"
                >
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </button>
            </div>

            <!-- Thumb-Friendly Bottom Navigation (Max 4 Items + Safe Area) -->
            <nav
                aria-label="Navigasi utama"
                class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md border-t border-slate-200/80 bg-white/95 px-2 pt-1.5 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_20px_rgba(15,23,42,0.06)] backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 dark:shadow-[0_-4px_20px_rgba(0,0,0,0.35)]"
            >
                <div class="grid grid-cols-4 items-center gap-1 pb-2">
                    <a
                        href="{{ route('home') }}"
                        class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-medium transition {{ request()->routeIs('home') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Beranda</span>
                    </a>

                    <a
                        href="{{ route('transactions.index') }}"
                        class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-medium transition {{ request()->routeIs('transactions.*') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                        </svg>
                        <span>Riwayat</span>
                    </a>

                    <a
                        href="{{ route('budgets.index') }}"
                        class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-medium transition {{ request()->routeIs('budgets.*') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
                        </svg>
                        <span>Budget</span>
                    </a>

                    <a
                        href="{{ route('reports.index') }}"
                        class="flex min-h-[48px] flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-medium transition {{ request()->routeIs('reports.*') ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        <span>Laporan</span>
                    </a>
                </div>
            </nav>

            <!-- Global Quick Add & Edit Bottom Sheet -->
            <x-transaction-sheet :categories="$quickAddCategories" />
        </div>
    </body>
</html>
