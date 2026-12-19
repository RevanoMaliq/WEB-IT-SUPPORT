<x-app-layout title="Profil Saya">
    <x-page-header title="Profil Saya" subtitle="Kelola data akun dan password Anda." />
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Data Akun</h2><x-badge :value="$user->role" :label="$user->roleLabel()" /></div>
            <form method="POST" action="{{ route('profile.update') }}" class="card-body space-y-4">
                @csrf @method('PUT')
                <x-form.input name="name" label="Nama" :value="$user->name" required />
                <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
                <x-form.input name="phone" label="No. HP" :value="$user->phone" />
                <div class="text-xs text-gray-500">Login terakhir: {{ tgl($user->last_login_at, 'd M Y H:i') }} dari {{ $user->last_login_ip ?? '-' }}</div>
                <button class="btn btn-primary">Simpan Profil</button>
            </form>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Ganti Password</h2></div>
            <form method="POST" action="{{ route('profile.password') }}" class="card-body space-y-4">
                @csrf @method('PUT')
                @if ($user->must_change_password)
                    <div class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-200">Akun Anda masih memakai password awal. Silakan ganti sekarang.</div>
                @endif
                <x-form.input name="current_password" type="password" label="Password saat ini" required autocomplete="current-password" />
                <x-form.input name="password" type="password" label="Password baru" required autocomplete="new-password" hint="Minimal 8 karakter, kombinasi huruf dan angka." />
                <x-form.input name="password_confirmation" type="password" label="Ulangi password baru" required autocomplete="new-password" />
                <button class="btn btn-navy">Ganti Password</button>
            </form>
        </div>
    </div>
</x-app-layout>
