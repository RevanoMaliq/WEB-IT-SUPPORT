<!DOCTYPE html>
<html lang="id" class="h-full bg-ground" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · Smile IT Center</title>
    @include('partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-gray-900">
<div class="mx-auto flex min-h-screen max-w-5xl flex-col px-6 py-6">
    <header class="flex items-center gap-3">
        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-royal-600 text-sm font-semibold text-on-accent">IT</span>
        <span class="min-w-0 leading-tight">
            <span class="block text-sm font-semibold text-navy-900">Smile IT Center</span>
            <span class="block text-xs text-gray-500">{{ config('smileit.company') }}</span>
        </span>
        <x-theme-toggle class="ml-auto" />
    </header>

    <main class="grid flex-1 items-center gap-10 py-10 lg:grid-cols-2 lg:gap-20">
        <div class="mx-auto w-full max-w-sm lg:order-2">
            <h1 class="text-2xl font-semibold text-navy-900">Masuk</h1>
            <p class="mt-1 text-sm text-gray-500">Gunakan akun yang diberikan Administrator IT.</p>
            @if (config('smileit.demo'))
                <div class="mt-5 rounded-lg bg-royal-50 p-4 text-sm text-navy-800 ring-1 ring-royal-200">
                    <div class="font-semibold">Mode Demo — data contoh</div>
                    <p class="mt-0.5 text-xs text-gray-600">Password semua akun: <span class="font-mono font-semibold">{{ \Database\Seeders\DemoSeeder::PASSWORD }}</span></p>
                    <div class="mt-3 flex flex-wrap gap-2" x-data>
                        @foreach (['admin@demo.test' => 'Admin', 'staff@demo.test' => 'Staff IT', 'manajemen@demo.test' => 'Management'] as $demoEmail => $demoRole)
                            <button type="button" class="btn btn-secondary btn-sm"
                                    @click="document.querySelector('[name=email]').value='{{ $demoEmail }}'; document.querySelector('[name=password]').value='{{ \Database\Seeders\DemoSeeder::PASSWORD }}'">{{ $demoRole }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="mt-5 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-200">{{ session('error') }}</div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <x-form.input name="email" type="email" label="Email" required autofocus autocomplete="username" />
                <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
                <x-form.checkbox name="remember" label="Ingat saya di perangkat ini" />
                <button class="btn btn-primary w-full py-2.5" data-loading="Memproses…">Masuk</button>
            </form>
        </div>

        <div class="mx-auto w-full max-w-sm border-t border-line pt-8 lg:order-1 lg:max-w-md lg:border-0 lg:pt-0">
            <h2 class="text-2xl font-semibold text-balance text-navy-900 lg:text-3xl">Karyawan, ada masalah IT?</h2>
            <p class="mt-3 text-sm leading-relaxed text-gray-500 lg:text-base">Tidak perlu login. Ceritakan kendalanya, lalu tiketnya langsung masuk ke tim IT Support.</p>
            <a href="{{ route('tickets.create') }}" class="btn btn-navy mt-5 py-2.5">Lapor Masalah IT</a>
        </div>
    </main>

    <footer class="text-xs text-gray-500">Aplikasi internal. Akses hanya melalui jaringan kantor atau VPN resmi.</footer>
</div>
</body>
</html>
