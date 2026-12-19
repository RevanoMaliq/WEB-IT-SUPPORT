<x-app-layout :title="$article->exists ? 'Edit Artikel' : 'Tulis Artikel'">
    <x-page-header :title="$article->exists ? 'Edit Artikel' : 'Tulis Artikel Baru'" :subtitle="$article->exists ? 'Versi saat ini: v'.$article->version.' — perubahan isi akan membuat versi baru.' : null" :back="$article->exists ? route('kb.show', $article) : route('kb.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $article->exists ? route('kb.update', $article) : route('kb.store') }}" class="space-y-6">
        @csrf
        @if ($article->exists) @method('PUT') @endif
        <div class="card">
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.input name="title" label="Judul" :value="$article->title" required class="sm:col-span-2" />
                <x-form.select name="category_id" label="Kategori" :options="$categories" :value="$article->category_id" placeholder="— Pilih —" required />
                <x-form.textarea name="summary" label="Ringkasan" :value="$article->summary" rows="2" class="sm:col-span-2 lg:col-span-3" hint="1–2 kalimat, tampil di daftar & hasil pencarian." />
                <x-form.richtext name="body" label="Isi artikel" :value="$article->body" required class="sm:col-span-2 lg:col-span-3" hint="Gunakan judul, daftar bernomor, dan blok kode. Gambar/screenshot bisa di-drag & drop atau paste langsung." />
                <x-form.input name="tags" label="Tag" :value="$article->tags" placeholder="mikrotik, vpn, backup" hint="Pisahkan dengan koma." />
                <x-form.select name="status" label="Status" :options="config('smileit.kb_statuses')" :value="$article->status" required />
                <x-form.input name="change_note" label="Catatan perubahan" placeholder="{{ $article->exists ? 'cth. Tambah langkah backup otomatis' : 'Versi awal' }}" />
                <x-form.checkbox name="is_pinned" label="Sematkan di atas (penting)" :checked="$article->is_pinned" />
                <div class="sm:col-span-2 lg:col-span-3"><x-form.attachments label="Lampiran (PDF, template, file konfigurasi)" /></div>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ $article->exists ? route('kb.show', $article) : route('kb.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
