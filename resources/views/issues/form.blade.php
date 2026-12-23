<x-app-layout :title="$issue->exists ? 'Edit Permasalahan' : 'Catat Permasalahan'">
    <x-page-header :title="$issue->exists ? 'Edit '.$issue->code : 'Catat Permasalahan'" :back="$issue->exists ? route('issues.show', $issue) : route('issues.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $issue->exists ? route('issues.update', $issue) : route('issues.store') }}" class="space-y-6">
        @csrf
        @if ($issue->exists) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Informasi Laporan</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.input name="title" label="Judul singkat" :value="$issue->title" required class="sm:col-span-2" placeholder="cth. Printer Epson L3110 paper jam" />
                <x-form.input name="reported_at" type="date" label="Tanggal" :value="$issue->reported_at" required />
                <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$issue->location_id" :current="$issue->location" placeholder="— Pilih —" required />
                <x-form.select name="device_id" label="Perangkat (opsional)" :options="$devices" :value="$issue->device_id" :current="$issue->device" placeholder="— Tidak terkait perangkat —" />
                <x-form.select name="category" label="Kategori" :options="config('smileit.issue_categories')" :value="$issue->category" required />
                <x-form.input name="reporter" label="Pelapor" :value="$issue->reporter" placeholder="Nama pelapor" />
                <x-form.input name="reporter_department" label="Divisi pelapor" :value="$issue->reporter_department" />
                <x-form.input name="reporter_contact" label="Kontak pelapor" :value="$issue->reporter_contact" placeholder="No. HP / ekstensi" />
                <x-form.select name="priority" label="Prioritas" :options="config('smileit.issue_priorities')" :value="$issue->priority" required />
                <x-form.select name="status" label="Status" :options="config('smileit.issue_statuses')" :value="$issue->status" required />
                <x-form.select name="handled_by" label="PIC / Ditangani oleh" :options="$users" :value="$issue->handled_by" :current="$issue->handler" placeholder="— Belum ditentukan —" />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Analisis & Solusi</h2></div>
            <div class="card-body grid gap-4 lg:grid-cols-2">
                <x-form.textarea name="problem" label="Permasalahan / gejala" :value="$issue->problem" rows="4" required />
                <x-form.textarea name="cause" label="Penyebab" :value="$issue->cause" rows="4" />
                <x-form.textarea name="troubleshooting" label="Tindakan troubleshooting" :value="$issue->troubleshooting" rows="5" hint="Tulis langkah-langkah yang dicoba, termasuk yang tidak berhasil." />
                <x-form.textarea name="solution" label="Solusi" :value="$issue->solution" rows="5" hint="Solusi akhir yang berhasil — akan muncul sebagai referensi kasus serupa." />
                <div class="lg:col-span-2"><x-form.attachments label="Dokumentasi (foto, screenshot, log)" /></div>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ $issue->exists ? route('issues.show', $issue) : route('issues.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
