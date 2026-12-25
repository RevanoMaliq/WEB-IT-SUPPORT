<!DOCTYPE html>
<html lang="id" class="h-full bg-ground" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Smile IT Center</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='6' fill='%2314181d'/><text x='16' y='22' font-size='16' font-family='Arial' font-weight='bold' fill='%23a9c4ff' text-anchor='middle'>IT</text></svg>">
    @include('partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-gray-900" x-data="{ sidebar: false }" :class="{ 'overflow-hidden lg:overflow-auto': sidebar }">
@php
    $u = auth()->user();
    $canManage = $u->canManage();
    $newTickets = $canManage ? \App\Models\Issue::newTickets()->count() : 0;
    // [nama menu, route, ikon, pola route aktif, izin]
    $mainNav = [
        ['Dashboard', 'dashboard', 'home', ['dashboard'], null],
        ['Permasalahan & Solusi', 'issues.index', 'bug', ['issues.*'], null],
        ['Inventaris IT', 'devices.index', 'cpu', ['devices.*'], null],
        ['Maintenance', 'maintenances.index', 'wrench', ['maintenances.*'], null],
        ['Password Vault', 'vault.index', 'key', ['vault.*'], 'view-sensitive'],
    ];
    $moreNav = [
        ['Dokumentasi Jaringan', 'network.ips.index', 'network', ['network.*'], null],
        ['Knowledge Base', 'kb.index', 'book', ['kb.*'], null],
        ['Aktivitas Harian', 'activities.index', 'clipboard', ['activities.*'], null],
        ['Laporan', 'reports.index', 'chart', ['reports.*'], null],
        ['Master Data', 'settings.locations.index', 'map', ['settings.locations.*', 'settings.device-categories.*', 'settings.kb-categories.*'], 'manage'],
        ['Pengguna & Hak Akses', 'settings.users.index', 'user', ['settings.users.*'], 'admin'],
        ['Audit Log', 'settings.audit.index', 'shield', ['settings.audit.*'], 'admin'],
        ['Sampah', 'settings.trash.index', 'trash', ['settings.trash.*'], 'admin'],
    ];
    $allowed = fn ($item) => ! $item[4] || Gate::allows($item[4]);
    $mainNav = array_values(array_filter($mainNav, $allowed));
    $moreNav = array_values(array_filter($moreNav, $allowed));
    $isActive = fn ($item) => request()->routeIs(...$item[3]);
    $moreActive = collect($moreNav)->contains($isActive);

    // Tujuan cepat di kolom pencarian (hanya menu yang boleh dibuka pengguna ini)
    $quick = collect($mainNav)->concat($moreNav)->map(fn ($n) => ['label' => $n[0], 'url' => route($n[1])]);
    $create = $canManage ? [
        ['Catat permasalahan', route('issues.create'), 'bug'],
        ['Catat aktivitas', route('activities.create'), 'clipboard'],
        ['Jadwalkan maintenance', route('maintenances.create'), 'wrench'],
        ['Tambah perangkat', route('devices.create'), 'cpu'],
    ] : [];
    foreach ($create as $c) {
        $quick->push(['label' => $c[0], 'url' => $c[1]]);
    }
@endphp

{{-- Latar gelap saat menu dibuka di HP --}}
<div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-black/60 lg:hidden" @click="sidebar = false" x-transition.opacity></div>

<aside class="no-print fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-sidebar transition-transform duration-200 lg:translate-x-0"
       :class="{ 'translate-x-0': sidebar, '-translate-x-full': ! sidebar }" @keydown.escape.window="sidebar = false">
    <div class="flex h-16 shrink-0 items-center gap-3 px-5">
        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-royal-600 text-sm font-semibold text-on-accent">IT</div>
        <div class="min-w-0 leading-tight">
            <div class="truncate text-sm font-semibold text-navy-900">Smile IT Center</div>
            <div class="truncate text-xs text-gray-500">{{ config('smileit.company') }}</div>
        </div>
        <button class="btn btn-ghost btn-sm ml-auto lg:hidden" @click="sidebar = false" aria-label="Tutup menu"><x-icon name="x" /></button>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="Menu utama"
         x-data="{ more: @js($moreActive || ! $canManage) || localStorage.getItem('smileit-menu') === '1' }" x-init="$watch('more', v => localStorage.setItem('smileit-menu', v ? '1' : '0'))">
        <div class="space-y-1">
            @foreach ($mainNav as $item)
                <a href="{{ route($item[1]) }}" class="nav-link {{ $isActive($item) ? 'active' : '' }}" @if ($isActive($item)) aria-current="page" @endif>
                    <x-icon :name="$item[2]" class="h-5 w-5 shrink-0" /> {{ $item[0] }}
                    @if ($item[1] === 'issues.index' && $newTickets)
                        <span class="count ml-auto" title="Tiket baru dari karyawan">{{ $newTickets }}</span>
                    @endif
                </a>
            @endforeach
        </div>
        <button type="button" class="nav-link mt-3 w-full" @click="more = ! more" :aria-expanded="more" aria-controls="menu-lainnya">
            <x-icon name="dots" class="h-5 w-5 shrink-0" stroke-width="2.6" /> Menu lainnya
            <x-icon name="chevron-down" class="ml-auto h-4 w-4 transition-transform" ::class="more && 'rotate-180'" />
        </button>
        <div id="menu-lainnya" class="space-y-1 pt-1" x-show="more" x-collapse @unless ($moreActive || ! $canManage) x-cloak @endunless>
            @foreach ($moreNav as $item)
                <a href="{{ route($item[1]) }}" class="nav-link {{ $isActive($item) ? 'active' : '' }}" @if ($isActive($item)) aria-current="page" @endif>
                    <x-icon :name="$item[2]" class="h-5 w-5 shrink-0" /> {{ $item[0] }}
                </a>
            @endforeach
            <a href="{{ route('tickets.create') }}" target="_blank" class="nav-link" title="Formulir tiket untuk karyawan"><x-icon name="link" class="h-5 w-5 shrink-0" /> Form Tiket ↗</a>
        </div>
    </nav>
    <div class="flex items-center gap-1 border-t border-line p-3">
        <a href="{{ route('profile.edit') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-lg px-2 py-2 hover:bg-gray-100" title="Profil saya">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-navy-100 text-xs font-semibold text-navy-900">{{ $u->initials() }}</div>
            <div class="min-w-0 leading-tight">
                <div class="truncate text-sm font-medium text-navy-900">{{ $u->name }}</div>
                <div class="text-xs text-gray-500">{{ $u->roleLabel() }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-ghost btn-sm" title="Keluar" aria-label="Keluar"><x-icon name="logout" class="h-5 w-5" /></button>
        </form>
    </div>
</aside>

<div class="lg:pl-64">
    <header class="no-print sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-line bg-ground/95 px-4 backdrop-blur sm:gap-3 sm:px-6 lg:px-8">
        <form action="{{ route('search') }}" method="GET" class="relative w-full max-w-lg" role="search"
              x-data="quickSearch(@js($quick->values()))" @click.outside="open = false" @keydown.window="shortcut($event)" @submit="go($event)">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input type="search" name="q" x-ref="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Cari perangkat, masalah, IP, panduan…" autocomplete="off" aria-label="Cari"
                   @input="type($event.target.value)" @focus="type($event.target.value)" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.escape="open = false"
                   class="form-input bg-panel pl-9 ring-gray-300 sm:pr-10">
            <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded bg-gray-100 px-1.5 font-mono text-xs text-gray-500 sm:block" x-show="! open" title="Tekan / untuk mencari">/</kbd>
            <div x-show="open" x-cloak class="absolute inset-x-0 top-full z-10 mt-2 overflow-hidden rounded-xl bg-raised p-1.5 text-sm shadow-lg ring-1 ring-gray-300">
                <template x-for="(it, i) in hits" :key="it.url">
                    <a :href="it.url" class="block rounded-lg px-3 py-2 text-navy-900" :class="active === i ? 'bg-navy-100' : ''" @mouseenter="active = i"><span class="text-gray-500">Buka</span> <span x-text="it.label"></span></a>
                </template>
                <button class="block w-full truncate rounded-lg px-3 py-2 text-left text-navy-900" :class="active === hits.length ? 'bg-navy-100' : ''" @mouseenter="active = hits.length"><span class="text-gray-500">Cari di semua data:</span> <span x-text="term"></span></button>
            </div>
        </form>
        <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
            <x-theme-toggle />
            @if ($create)
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" class="btn btn-primary" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" aria-label="Catat baru"><x-icon name="plus" class="h-4 w-4" /><span class="hidden sm:inline">Catat</span></button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute right-0 top-full mt-2 w-60 rounded-xl bg-raised p-1.5 shadow-lg ring-1 ring-gray-300">
                        @foreach ($create as [$label, $url, $icon])
                            <a href="{{ $url }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-navy-900 hover:bg-navy-100"><x-icon :name="$icon" class="h-5 w-5 text-gray-500" /> {{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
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
                <div x-data="{ show: true }" x-show="show" role="status" class="mb-4 flex items-start gap-3 rounded-lg px-4 py-3 text-sm ring-1 {{ $cls }}">
                    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
                    <div class="flex-1">{{ session($key) }}</div>
                    <button @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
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
    <footer class="px-6 pb-28 text-center text-xs text-gray-500 lg:pb-6">Smile IT Center · {{ config('smileit.company') }} · Aplikasi internal, akses terbatas</footer>
</div>

{{-- Menu bawah di HP: empat halaman yang paling sering dibuka + menu lengkap --}}
<nav class="no-print fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-sidebar pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu cepat">
    @foreach ([['Dashboard', 'Dashboard'], ['Permasalahan & Solusi', 'Masalah'], ['Inventaris IT', 'Inventaris'], ['Maintenance', 'Maintenance']] as [$name, $short])
        @php $item = collect($mainNav)->firstWhere(0, $name); @endphp
        <a href="{{ route($item[1]) }}" class="relative flex flex-col items-center gap-0.5 px-0.5 py-2.5 text-[11px] font-medium {{ $isActive($item) ? 'text-royal-600' : 'text-gray-500' }}" @if ($isActive($item)) aria-current="page" @endif>
            <x-icon :name="$item[2]" class="h-6 w-6" /> {{ $short }}
            @if ($item[1] === 'issues.index' && $newTickets)<span class="count absolute left-1/2 top-1 ml-1.5">{{ $newTickets }}</span>@endif
        </a>
    @endforeach
    <button type="button" class="flex flex-col items-center gap-0.5 px-0.5 py-2.5 text-[11px] font-medium {{ $moreActive || request()->routeIs('vault.*', 'profile.*') ? 'text-royal-600' : 'text-gray-500' }}" @click="sidebar = true" aria-label="Buka menu lengkap"><x-icon name="menu" class="h-6 w-6" /> Menu</button>
</nav>

{{-- Toast --}}
<div x-data="{ items: [] }" @toast.window="items.push({ id: Date.now(), ...$event.detail }); setTimeout(() => items.shift(), 4000)" role="status"
     class="pointer-events-none fixed bottom-24 right-4 z-[80] flex flex-col gap-2 lg:bottom-4">
    <template x-for="t in items" :key="t.id">
        <div class="pointer-events-auto rounded-lg px-4 py-3 text-sm font-medium shadow-lg" :class="t.type === 'error' ? 'bg-st-bad text-on-accent' : 'bg-royal-600 text-on-accent'" x-text="t.message"></div>
    </template>
</div>
</body>
</html>
