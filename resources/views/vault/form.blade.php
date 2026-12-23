<x-app-layout :title="$entry->exists ? 'Edit Kredensial' : 'Tambah Kredensial'">
    <x-page-header :title="$entry->exists ? 'Edit: '.$entry->name : 'Tambah Kredensial'" :back="route('vault.index')" />
    <form method="POST" action="{{ $entry->exists ? route('vault.update', $entry) : route('vault.store') }}" class="card" autocomplete="off" x-data="{ show: false }">
        @csrf
        @if ($entry->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="name" label="Nama sistem / perangkat" :value="$entry->name" required class="sm:col-span-2" placeholder="cth. MikroTik CCR Ngagel" />
            <x-form.select name="category" label="Kategori" :options="config('smileit.vault_categories')" :value="$entry->category" required />
            <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$entry->location_id" :current="$entry->location" placeholder="— Umum —" />
            <x-form.input name="access_url" label="URL / IP akses" :value="$entry->access_url" placeholder="https://192.168.1.1 atau winbox 10.0.0.1:8291" class="sm:col-span-2" />
            <x-form.input name="username" label="Username" :value="$entry->username" autocomplete="off" />
            <div>
                <label class="form-label">Password @if (! $entry->exists)<span class="text-red-500">*</span>@endif</label>
                <div class="flex gap-1">
                    <input :type="show ? 'text' : 'password'" name="secret" id="f-secret" class="form-input font-mono {{ $errors->has('secret') ? 'form-input-error' : '' }}" autocomplete="new-password" @if (! $entry->exists) required @endif placeholder="{{ $entry->exists ? 'Kosongkan bila tidak diganti' : '' }}">
                    <button type="button" class="btn btn-secondary px-2" @click="show = !show" title="Tampilkan"><x-icon name="eye" class="h-4 w-4" /></button>
                    <button type="button" class="btn btn-secondary px-2 text-xs" @click="document.getElementById('f-secret').value = generatePassword(16); show = true" title="Buat password acak">Acak</button>
                </div>
                @error('secret')<p class="form-error">{{ $message }}</p>@enderror
                @if ($entry->exists)<p class="form-hint">Terakhir diganti: {{ tgl($entry->password_changed_at, 'd M Y H:i') }}</p>@endif
            </div>
            <x-form.input name="pic" label="PIC" :value="$entry->pic" placeholder="Penanggung jawab" />
            @can('admin')
                <x-form.select name="access_level" label="Hak akses" :options="config('smileit.vault_access_levels')" :value="$entry->access_level" required />
            @else
                <input type="hidden" name="access_level" value="staff">
            @endcan
            <x-form.textarea name="notes" label="Keterangan (tidak terenkripsi)" :value="$entry->notes" class="sm:col-span-2 lg:col-span-3" hint="Info umum saja. Jangan menulis password/PIN di sini." />
            <x-form.textarea name="secret_notes" label="Catatan rahasia (terenkripsi)" value="" rows="3" class="sm:col-span-2 lg:col-span-3"
                :hint="$entry->exists && $entry->getRawOriginal('secret_notes') ? 'Sudah ada catatan rahasia tersimpan. Isi untuk mengganti; kosongkan untuk mempertahankan.' : 'Opsional: PIN, recovery code, kunci WiFi tamu, dsb.'" />
            @if ($entry->exists && $entry->getRawOriginal('secret_notes'))
                <x-form.checkbox name="clear_secret_notes" label="Hapus catatan rahasia yang tersimpan" />
            @endif
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <a href="{{ route('vault.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan Terenkripsi</button>
        </div>
    </form>
</x-app-layout>
