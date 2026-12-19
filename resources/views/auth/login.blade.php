<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · Smile IT Center</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
<div class="flex min-h-full">
    <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-navy-900 p-12 lg:flex">
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-royal-600/20 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-royal-400/10 blur-3xl"></div>
        <div class="relative flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-royal-600 font-bold text-white">IT</div>
            <div>
                <div class="font-semibold text-white">Smile IT Center</div>
                <div class="text-xs text-navy-300">{{ config('smileit.company') }}</div>
            </div>
        </div>
        <div class="relative">
            <h1 class="text-3xl font-semibold leading-tight text-white">Pusat administrasi &amp;<br>dokumentasi IT Support</h1>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-navy-200">Inventaris perangkat, permasalahan &amp; solusi, dokumentasi jaringan, password vault, maintenance, dan knowledge base untuk Kantor Ngagel, Rungkut, MSI, dan SMK.</p>
        </div>
        <div class="relative text-xs text-navy-400">Aplikasi internal. Akses hanya melalui jaringan kantor / VPN resmi.</div>
    </div>
    <div class="flex flex-1 items-center justify-center bg-gray-50 px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy-900 font-bold text-white">IT</div>
                <div class="font-semibold text-navy-900">Smile IT Center</div>
            </div>
            <h2 class="text-2xl font-semibold text-navy-900">Masuk</h2>
            <p class="mt-1 text-sm text-gray-500">Gunakan akun yang diberikan Administrator IT.</p>
            @if (config('smileit.demo'))
                <div class="mt-6 rounded-xl bg-royal-50 p-4 text-sm text-navy-800 ring-1 ring-royal-200">
                    <div class="font-semibold">Mode Demo — data contoh</div>
                    <p class="mt-0.5 text-xs text-gray-600">Password semua akun: <span class="font-mono font-semibold">{{ \Database\Seeders\DemoSeeder::PASSWORD }}</span></p>
                    <div class="mt-2 flex flex-wrap gap-2" x-data>
                        @foreach (['admin@demo.test' => 'Admin', 'staff@demo.test' => 'Staff IT', 'manajemen@demo.test' => 'Management'] as $demoEmail => $demoRole)
                            <button type="button" class="btn btn-secondary btn-sm"
                                    @click="document.querySelector('[name=email]').value='{{ $demoEmail }}'; document.querySelector('[name=password]').value='{{ \Database\Seeders\DemoSeeder::PASSWORD }}'">{{ $demoRole }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            @if (session('error'))
                <div class="mt-6 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-200">{{ session('error') }}</div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-4">
                @csrf
                <x-form.input name="email" type="email" label="Email" required autofocus autocomplete="username" />
                <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
                <x-form.checkbox name="remember" label="Ingat saya di perangkat ini" />
                <button class="btn btn-primary w-full py-2.5" data-loading="Memproses…">Masuk</button>
            </form>
            <div class="mt-8 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-200">
                <div class="font-medium text-navy-900">Karyawan, ada masalah IT?</div>
                <p class="mt-0.5 text-xs text-gray-500">Tidak perlu login — kirim tiket ke IT Support.</p>
                <a href="{{ route('tickets.create') }}" class="btn btn-secondary btn-sm mt-3">Lapor Masalah IT →</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
