<x-app-layout :title="$category->exists ? 'Edit Kategori KB' : 'Tambah Kategori KB'">
    <x-page-header :title="$category->exists ? 'Edit Kategori KB' : 'Tambah Kategori KB'" :back="route('settings.kb-categories.index')">
        <x-slot:actions>@if ($category->exists)<x-delete-button :action="route('settings.kb-categories.destroy', $category)" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $category->exists ? route('settings.kb-categories.update', $category) : route('settings.kb-categories.store') }}" class="card">
        @csrf @if ($category->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <x-form.input name="name" label="Nama kategori" :value="$category->name" required class="sm:col-span-2" />
            <x-form.input name="sort_order" type="number" min="0" label="Urutan" :value="$category->sort_order" />
            <x-form.textarea name="description" label="Keterangan" :value="$category->description" class="sm:col-span-3" />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3"><a href="{{ route('settings.kb-categories.index') }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-app-layout>
