<x-app-layout :title="$doc->exists ? 'Edit Dokumen' : 'Tambah Dokumen'">
    <x-page-header :title="$doc->exists ? 'Edit Dokumen' : 'Tambah Dokumen Jaringan'" :back="$doc->exists ? route('network.documents.show', $doc) : route('network.documents.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $doc->exists ? route('network.documents.update', $doc) : route('network.documents.store') }}" class="card">
        @csrf
        @if ($doc->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="title" label="Judul" :value="$doc->title" required class="sm:col-span-2" placeholder="cth. Topologi Jaringan Kantor Ngagel 2026" />
            <x-form.select name="type" label="Jenis dokumen" :options="config('smileit.network_doc_types')" :value="$doc->type" required />
            <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$doc->location_id" :current="$doc->location" placeholder="— Semua / umum —" />
            <x-form.select name="device_id" label="Perangkat" :options="$devices" :value="$doc->device_id" :current="$doc->device" placeholder="— Tidak spesifik —" />
            <div class="grid grid-cols-2 gap-3">
                <x-form.input name="version" label="Versi" :value="$doc->version" placeholder="v1.0" />
                <x-form.input name="document_date" type="date" label="Tanggal" :value="$doc->document_date" />
            </div>
            <x-form.richtext name="content" label="Isi / penjelasan" :value="$doc->content" class="sm:col-span-2 lg:col-span-3" hint="Bisa menyisipkan gambar topologi/screenshot langsung ke isi (drag & drop)." />
            <div class="sm:col-span-2 lg:col-span-3"><x-form.attachments label="File (diagram .vsdx/.drawio/.pdf, backup .rsc/.backup, dsb.)" /></div>
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <a href="{{ route('network.documents.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
