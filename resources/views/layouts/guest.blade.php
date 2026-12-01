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
    <body class="min-h-screen bg-slate-50 pb-[env(safe-area-inset-bottom)] text-slate-900 antialiased transition-colors dark:bg-slate-950 dark:text-slate-100">
        <div class="mx-auto min-h-screen w-full max-w-md">
            @yield('content')
        </div>
    </body>
</html>
