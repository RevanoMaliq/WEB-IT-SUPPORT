<x-app-layout :title="$activity->exists ? 'Edit Aktivitas' : 'Catat Aktivitas'">
    <x-page-header :title="$activity->exists ? 'Edit Aktivitas' : 'Catat Aktivitas Harian'" :back="route('activities.index')">
        <x-slot:actions>@if ($activity->exists)<x-delete-button :action="route('activities.destroy', $activity)" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $activity->exists ? route('activities.update', $activity) : route('activities.store') }}" class="card" x-data="{ status: @js(old('status', $activity->status)) }">
        @csrf
        @if ($activity->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-form.input name="title" label="Pekerjaan" :value="$activity->title" required class="sm:col-span-2 lg:col-span-3" placeholder="cth. Instal ulang PC admin gudang" />
            <x-form.select name="category" label="Kategori" :options="config('smileit.activity_categories')" :value="$activity->category" required />
            <x-form.input name="date" type="date" label="Tanggal" :value="$activity->date" required />
            <x-form.input name="start_time" type="time" label="Jam mulai" :value="$activity->start_time ? substr($activity->start_time, 0, 5) : null" />
            <x-form.input name="end_time" type="time" label="Jam selesai" :value="$activity->end_time ? substr($activity->end_time, 0, 5) : null" />
            @can('admin')
                <x-form.select name="user_id" label="Petugas" :options="$users" :value="$activity->user_id" :current="$activity->user" required />
            @else
                <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                <div><label class="form-label">Petugas</label><div class="form-input bg-gray-50">{{ auth()->user()->name }}</div></div>
            @endcan
            <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$activity->location_id" :current="$activity->location" placeholder="— Pilih —" />
            <x-form.select name="device_id" label="Perangkat" :options="$devices" :value="$activity->device_id" :current="$activity->device" placeholder="— Tidak ada —" />
            <x-form.select name="issue_id" label="Terkait permasalahan" :options="$issues" :value="$activity->issue_id" :current="$activity->issue" placeholder="— Tidak ada —" class="sm:col-span-2" />
            <x-form.textarea name="description" label="Uraian pekerjaan" :value="$activity->description" rows="4" class="sm:col-span-2 lg:col-span-4" />
            <div>
                <label class="form-label">Status <span class="text-red-500">*</span></label>
                <select name="status" x-model="status" class="form-input">@foreach (config('smileit.activity_statuses') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <x-form.textarea name="follow_up" label="Tindak lanjut" :value="$activity->follow_up" rows="2" class="sm:col-span-2 lg:col-span-3" hint="Wajib diisi bila status Berlanjut." />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <a href="{{ route('activities.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
