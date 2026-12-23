@php
    $checklist = old('checklist', $m->checklist ?? []);
@endphp
<x-app-layout :title="$m->exists ? 'Edit Maintenance' : 'Jadwalkan Maintenance'">
    <x-page-header :title="$m->exists ? 'Edit Maintenance' : 'Jadwalkan / Catat Maintenance'" :back="$m->exists ? route('maintenances.show', $m) : route('maintenances.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $m->exists ? route('maintenances.update', $m) : route('maintenances.store') }}" class="space-y-6"
          x-data="{ status: @js(old('status', $m->status)), items: @js(array_values(array_map(fn ($i) => ['label' => $i['label'] ?? '', 'done' => (bool) ($i['done'] ?? false), 'note' => $i['note'] ?? ''], $checklist))) }">
        @csrf
        @if ($m->exists) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Jadwal</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.input name="title" label="Judul kegiatan" :value="$m->title" required class="sm:col-span-2" placeholder="cth. Maintenance bulanan server" />
                <x-form.select name="type" label="Jenis" :options="config('smileit.maintenance_types')" :value="$m->type" required />
                <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$m->location_id" :current="$m->location" placeholder="— Pilih —" required />
                <x-form.select name="device_id" label="Perangkat" :options="$devices" :value="$m->device_id" :current="$m->device" placeholder="— Umum / banyak perangkat —" />
                <x-form.select name="technician_id" label="Teknisi" :options="$users" :value="$m->technician_id" :current="$m->technician" placeholder="— Pilih —" />
                <x-form.input name="scheduled_date" type="date" label="Tanggal jadwal" :value="$m->scheduled_date" required />
                <div>
                    <label class="form-label">Status <span class="text-red-500">*</span></label>
                    <select name="status" x-model="status" class="form-input">@foreach (config('smileit.maintenance_statuses') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                </div>
                <x-form.input name="performed_date" type="date" label="Tanggal pelaksanaan" :value="$m->performed_date" hint="Wajib diisi bila status Selesai." />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Checklist Pemeriksaan</h2><button type="button" class="btn btn-secondary btn-sm" @click="items.push({ label: '', done: false, note: '' })"><x-icon name="plus" class="h-4 w-4" /> Item</button></div>
            <div class="card-body space-y-2">
                <template x-for="(item, i) in items" :key="i">
                    <div class="flex flex-col gap-2 rounded-lg bg-gray-50 p-2 sm:flex-row sm:items-center">
                        <label class="flex flex-1 items-center gap-2">
                            <input type="hidden" :name="`checklist[${i}][done]`" :value="item.done ? 1 : 0">
                            <input type="checkbox" x-model="item.done" class="h-4 w-4 rounded border-gray-300 text-royal-600">
                            <input type="text" :name="`checklist[${i}][label]`" x-model="item.label" class="form-input" placeholder="Item pemeriksaan">
                        </label>
                        <input type="text" :name="`checklist[${i}][note]`" x-model="item.note" class="form-input sm:w-64" placeholder="Catatan hasil">
                        <button type="button" class="text-gray-400 hover:text-red-600" @click="items.splice(i, 1)" title="Hapus"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                </template>
                <p x-show="items.length === 0" class="text-sm text-gray-400">Belum ada item checklist.</p>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Hasil</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.textarea name="actions" label="Tindakan yang dilakukan" :value="$m->actions" rows="4" class="sm:col-span-2 lg:col-span-3" />
                <x-form.select name="condition_after" label="Kondisi perangkat setelahnya" :options="config('smileit.device_conditions')" :value="$m->condition_after" placeholder="— Tidak diubah —" hint="Jika diisi & selesai, kondisi di inventaris ikut diperbarui." />
                <x-form.input name="cost" type="number" min="0" step="1" label="Biaya (Rp)" :value="(int) $m->cost" />
                <x-form.input name="next_schedule_date" type="date" label="Jadwal berikutnya" :value="$m->next_schedule_date" hint="Saat selesai, jadwal berikutnya dibuat otomatis." />
                <x-form.textarea name="notes" label="Catatan" :value="$m->notes" class="sm:col-span-2 lg:col-span-3" />
                <div class="sm:col-span-2 lg:col-span-3"><x-form.attachments label="Dokumentasi (foto sebelum/sesudah, nota)" /></div>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ $m->exists ? route('maintenances.show', $m) : route('maintenances.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
