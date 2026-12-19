<x-app-layout :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'">
    <x-page-header :title="$user->exists ? 'Edit: '.$user->name : 'Tambah Pengguna'" :back="route('settings.users.index')">
        <x-slot:actions>@if ($user->exists && $user->id !== auth()->id())<x-delete-button :action="route('settings.users.destroy', $user)" label="Hapus" confirm="Nonaktifkan dan hapus pengguna ini?" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $user->exists ? route('settings.users.update', $user) : route('settings.users.store') }}" class="card" autocomplete="off">
        @csrf @if ($user->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Nama" :value="$user->name" required />
            <x-form.input name="email" type="email" label="Email (untuk login)" :value="$user->email" required />
            <x-form.select name="role" label="Hak akses" :options="config('smileit.roles')" :value="$user->role" required :disabled="$user->id === auth()->id()" />
            <x-form.input name="position" label="Jabatan" :value="$user->position" />
            <x-form.input name="phone" label="No. HP" :value="$user->phone" />
            <div></div>
            <x-form.input name="password" type="password" :label="$user->exists ? 'Password baru (opsional)' : 'Password awal'" :required="! $user->exists" autocomplete="new-password" hint="Minimal 8 karakter, huruf & angka." />
            <x-form.input name="password_confirmation" type="password" label="Ulangi password" autocomplete="new-password" />
            <x-form.checkbox name="is_active" label="Akun aktif" :checked="$user->is_active" />
            <x-form.checkbox name="must_change_password" label="Wajib ganti password saat login" :checked="$user->must_change_password" />
            @if ($user->id === auth()->id())<input type="hidden" name="role" value="{{ $user->role }}"><p class="text-xs text-gray-500 sm:col-span-2">Anda tidak dapat mengubah role atau menonaktifkan akun sendiri.</p>@endif
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3"><a href="{{ route('settings.users.index') }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-app-layout>
