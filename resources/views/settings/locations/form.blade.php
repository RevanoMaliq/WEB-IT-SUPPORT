<x-app-layout :title="$location->exists ? 'Edit Lokasi' : 'Tambah Lokasi'">
    <x-page-header :title="$location->exists ? 'Edit Lokasi' : 'Tambah Lokasi'" :back="route('settings.locations.index')">
        <x-slot:actions>@if ($location->exists)<x-delete-button :action="route('settings.locations.destroy', $location)" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $location->exists ? route('settings.locations.update', $location) : route('settings.locations.store') }}" class="card">
        @csrf @if ($location->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="code" label="Kode" :value="$location->code" required hint="Dipakai di kode aset, cth. NGL" />
            <x-form.input name="name" label="Nama lokasi" :value="$location->name" required />
            <x-form.select name="type" label="Jenis" :options="config('smileit.location_types')" :value="$location->type" required />
            <x-form.select name="parent_id" label="Kantor induk (untuk subcabang)" :options="$parents" :value="$location->parent_id" placeholder="— Tidak ada —" />
            <x-form.input name="pic" label="PIC lokasi" :value="$location->pic" />
            <x-form.input name="phone" label="Telepon" :value="$location->phone" />
            <x-form.textarea name="address" label="Alamat" :value="$location->address" class="sm:col-span-2" />
            <x-form.textarea name="notes" label="Catatan" :value="$location->notes" />
            <x-form.checkbox name="is_active" label="Lokasi aktif" :checked="$location->is_active" />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3"><a href="{{ route('settings.locations.index') }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-app-layout>
