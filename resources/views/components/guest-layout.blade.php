@props(['title' => 'Lapor Masalah IT'])
<!DOCTYPE html>
<html lang="id" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Smile IT Center</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-gray-900">
    <header class="bg-navy-900">
        <div class="mx-auto flex max-w-3xl items-center gap-3 px-4 py-4">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-royal-600 text-sm font-bold text-white">IT</div>
            <div class="leading-tight">
                <div class="text-sm font-semibold text-white">Smile IT Center</div>
                <div class="text-[11px] text-navy-300">Layanan IT Support · {{ config('smileit.company') }}</div>
            </div>
            <a href="{{ route('login') }}" class="ml-auto text-xs text-navy-300 hover:text-white">Login petugas IT</a>
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-6">
        @if (session('success'))
            <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ session('error') }}</div>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
