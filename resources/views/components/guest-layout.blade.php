@props(['title' => 'Lapor Masalah IT'])
<!DOCTYPE html>
<html lang="id" class="h-full bg-ground" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Smile IT Center</title>
    @include('partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-gray-900">
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-3">
            <a href="{{ route('tickets.create') }}" class="flex min-w-0 items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-royal-600 text-sm font-semibold text-on-accent">IT</span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-semibold text-navy-900">Smile IT Center</span>
                    <span class="block truncate text-xs text-gray-500">{{ config('smileit.company') }}</span>
                </span>
            </a>
            <div class="ml-auto flex shrink-0 items-center gap-1">
                <x-theme-toggle />
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Login petugas IT</a>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-4xl px-4 py-6">
        @if (session('success'))
            <div role="status" class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
