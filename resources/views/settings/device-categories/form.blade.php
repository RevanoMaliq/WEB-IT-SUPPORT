<x-app-layout :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'">
    <x-page-header :title="$category->exists ? 'Edit Kategori Perangkat' : 'Tambah Kategori Perangkat'" :back="route('settings.device-categories.index')">
        <x-slot:actions>@if ($category->exists)<x-delete-button :action="route('settings.device-categories.destroy', $category)" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $category->exists ? route('settings.device-categories.update', $category) : route('settings.device-categories.store') }}" class="card">
        @csrf @if ($category->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <x-form.input name="code" label="Kode" :value="$category->code" required hint="Dipakai di kode aset, cth. PC, SRV, CAM" />
            <x-form.input name="name" label="Nama kategori" :value="$category->name" required />
            <x-form.textarea name="description" label="Keterangan" :value="$category->description" class="sm:col-span-2" />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3"><a href="{{ route('settings.device-categories.index') }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-app-layout>
