<!DOCTYPE html>
<html lang="id" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Smile IT Center</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23172648'/><text x='16' y='22' font-size='16' font-family='Arial' font-weight='bold' fill='white' text-anchor='middle'>IT</text></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-gray-900" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
@php
    $u = auth()->user();
    $newTickets = $u->canManage() ? \App\Models\Issue::newTickets()->count() : 0;
    $nav = [
        ['Dashboard', 'dashboard', 'home', 'dashboard'],
        ['Inventaris IT', 'devices.index', 'cpu', 'devices.*'],
        ['Permasalahan & Solusi', 'issues.index', 'bug', 'issues.*'],
        ['Dokumentasi Jaringan', 'network.ips.index', 'network', 'network.*'],
        ['Password Vault', 'vault.index', 'key', 'vault.*', 'view-sensitive'],
        ['Maintenance', 'maintenances.index', 'wrench', 'maintenances.*'],
        ['Knowledge Base', 'kb.index', 'book', 'kb.*'],
        ['Aktivitas Harian', 'activities.index', 'clipboard', 'activities.*'],
        ['Laporan', 'reports.index', 'chart', 'reports.*'],
    ];
@endphp

{{-- Sidebar mobile overlay --}}
<div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-navy-950/60 lg:hidden" @click="sidebar = false" x-transition.opacity></div>

<aside id="sidebar-nav" class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-navy-900 transition-transform duration-200 lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-royal-600 text-sm font-bold text-white">IT</div>
        <div class="leading-tight">
            <div class="text-sm font-semibold text-white">Smile IT Center</div>
            <div class="text-xs text-navy-300">Smile Island Digital Printing</div>
        </div>
        <button class="ml-auto text-navy-200 lg:hidden" @click="sidebar = false" aria-label="Tutup menu"><x-icon name="x" /></button>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($nav as $item)
            @if (! isset($item[4]) || Gate::allows($item[4]))
                <a href="{{ route($item[1]) }}" class="nav-link {{ request()->routeIs($item[3]) ? 'active' : '' }}" @if (request()->routeIs($item[3])) aria-current="page" @endif>
                    <x-icon :name="$item[2]" class="h-5 w-5 shrink-0" /> {{ $item[0] }}
                    @if ($item[1] === 'issues.index' && $newTickets)
                        <span class="ml-auto rounded-full bg-red-500 px-2 py-0.5 text-xs font-semibold text-white" title="Tiket baru dari karyawan">{{ $newTickets }}</span>
                    @endif
                </a>
            @endif
        @endforeach
        @can('manage')
            <div class="px-3 pt-5 pb-1 text-xs font-semibold uppercase tracking-wider text-navy-400">Pengaturan</div>
            <a href="{{ route('settings.locations.index') }}" class="nav-link {{ request()->routeIs('settings.locations.*', 'settings.device-categories.*', 'settings.kb-categories.*') ? 'active' : '' }}"><x-icon name="map" class="h-5 w-5 shrink-0" /> Master Data</a>
            @can('admin')
                <a href="{{ route('settings.users.index') }}" class="nav-link {{ request()->routeIs('settings.users.*') ? 'active' : '' }}"><x-icon name="user" class="h-5 w-5 shrink-0" /> Pengguna & Hak Akses</a>
                <a href="{{ route('settings.audit.index') }}" class="nav-link {{ request()->routeIs('settings.audit.*') ? 'active' : '' }}"><x-icon name="shield" class="h-5 w-5 shrink-0" /> Audit Log</a>
                <a href="{{ route('settings.trash.index') }}" class="nav-link {{ request()->routeIs('settings.trash.*') ? 'active' : '' }}"><x-icon name="trash" class="h-5 w-5 shrink-0" /> Sampah</a>
            @endcan
        @endcan
    </nav>
    <div class="border-t border-white/10 p-3">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-white/5">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-royal-500/20 text-xs font-semibold text-royal-200">{{ $u->initials() }}</div>
            <div class="min-w-0 leading-tight">
                <div class="truncate text-sm font-medium text-white">{{ $u->name }}</div>
                <div class="text-xs text-navy-300">{{ $u->roleLabel() }}</div>
            </div>
        </a>
    </div>
</aside>

<div class="lg:pl-64">
    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-gray-200 bg-white/95 px-4 backdrop-blur sm:px-6">
        <button class="-ml-1 rounded-lg p-1.5 text-navy-700 hover:bg-gray-100 lg:hidden" @click="sidebar = true" aria-label="Buka menu" aria-controls="sidebar-nav" :aria-expanded="sidebar.toString()"><x-icon name="menu" class="h-6 w-6" /></button>
        <form action="{{ route('search') }}" method="GET" class="relative w-full max-w-md" role="search">
            <label for="global-search" class="sr-only">Cari di seluruh aplikasi</label>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
            <input id="global-search" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Cari perangkat, masalah, IP, panduan…"
                   class="w-full rounded-lg border-0 bg-gray-100 py-2 pl-9 pr-3 text-sm placeholder:text-gray-500 focus:bg-white focus:ring-2 focus:ring-royal-500">
        </form>
        <div class="ml-auto flex items-center gap-2">
            <a href="{{ route('tickets.create') }}" target="_blank" class="btn btn-ghost btn-sm hidden md:inline-flex" title="Formulir tiket untuk karyawan">Form Tiket ↗</a>
            <span class="hidden badge {{ badge_class($u->role) }} sm:inline-flex">{{ $u->roleLabel() }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-ghost btn-sm" title="Keluar"><x-icon name="logout" class="h-5 w-5" /><span class="hidden sm:inline">Keluar</span></button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @php
            $flashStyles = [
                'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-200', 'check-circle'],
                'error' => ['bg-red-50 text-red-800 ring-red-200', 'alert'],
                'warning' => ['bg-amber-50 text-amber-800 ring-amber-200', 'alert'],
            ];
        @endphp
        @foreach ($flashStyles as $key => [$cls, $icon])
            @if (session($key))
                <div x-data="{ show: true }" x-show="show" role="{{ $key === 'error' ? 'alert' : 'status' }}" class="mb-4 flex items-start gap-3 rounded-lg px-4 py-3 text-sm ring-1 {{ $cls }}">
                    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
                    <div class="flex-1">{{ session($key) }}</div>
                    <button @click="show = false" class="opacity-70 hover:opacity-100" aria-label="Tutup pesan"><x-icon name="x" class="h-4 w-4" /></button>
                </div>
            @endif
        @endforeach
        @if ($errors->any() && ! ($hideErrorSummary ?? false))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                <div class="font-medium">Periksa kembali isian formulir:</div>
                <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{ $slot }}
    </main>
    <footer class="px-6 pb-6 text-center text-xs text-gray-500">Smile IT Center · {{ config('smileit.company') }} · Aplikasi internal — akses terbatas</footer>
</div>

{{-- Toast --}}
<div x-data="{ items: [] }" @toast.window="items.push({ id: Date.now(), ...$event.detail }); setTimeout(() => items.shift(), 4000)"
     role="status" aria-live="polite" class="pointer-events-none fixed bottom-4 right-4 z-[60] flex flex-col gap-2">
    <template x-for="t in items" :key="t.id">
        <div class="pointer-events-auto rounded-lg px-4 py-3 text-sm text-white shadow-lg" :class="t.type === 'error' ? 'bg-red-600' : 'bg-navy-800'" x-text="t.message"></div>
    </template>
</div>
</body>
</html>
