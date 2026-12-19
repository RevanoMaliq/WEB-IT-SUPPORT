<x-app-layout :title="$device->exists ? 'Edit Perangkat' : 'Tambah Perangkat'">
    <x-page-header :title="$device->exists ? 'Edit '.$device->asset_code : 'Tambah Perangkat'" :back="$device->exists ? route('devices.show', $device) : route('devices.index')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $device->exists ? route('devices.update', $device) : route('devices.store') }}" class="space-y-6">
        @csrf
        @if ($device->exists) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Identitas Perangkat</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.input name="name" label="Nama perangkat" :value="$device->name" required placeholder="cth. PC Admin Produksi" />
                <x-form.select name="category_id" label="Kategori" :options="$categories" :value="$device->category_id" placeholder="— Pilih —" required />
                <x-form.input name="asset_code" label="Kode aset" :value="$device->asset_code" placeholder="Otomatis jika kosong" hint="Format otomatis: LOKASI-KATEGORI-001" />
                <x-form.input name="brand" label="Merk" :value="$device->brand" />
                <x-form.input name="model" label="Model / Tipe" :value="$device->model" />
                <x-form.input name="serial_number" label="Serial number" :value="$device->serial_number" />
                <x-form.textarea name="specifications" label="Spesifikasi" :value="$device->specifications" rows="4" class="sm:col-span-2 lg:col-span-3" placeholder="CPU, RAM, storage, OS, port, kapasitas, firmware, dll." />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Lokasi, Pengguna & Jaringan</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$device->location_id" placeholder="— Pilih —" required />
                <x-form.input name="room" label="Ruangan / Posisi" :value="$device->room" placeholder="cth. Ruang Server, Lt. 2" />
                <x-form.input name="assigned_to" label="Pengguna" :value="$device->assigned_to" />
                <x-form.input name="department" label="Divisi / Bagian" :value="$device->department" />
                <x-form.input name="ip_address" label="IP address" :value="$device->ip_address" placeholder="192.168.1.10" />
                <x-form.input name="mac_address" label="MAC address" :value="$device->mac_address" placeholder="AA:BB:CC:DD:EE:FF" />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Kondisi & Pembelian</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-form.select name="condition" label="Kondisi" :options="config('smileit.device_conditions')" :value="$device->condition" required />
                <x-form.select name="status" label="Status" :options="config('smileit.device_statuses')" :value="$device->status" required />
                <x-form.input name="vendor" label="Vendor / Toko" :value="$device->vendor" />
                <x-form.input name="purchase_date" type="date" label="Tanggal pembelian" :value="$device->purchase_date" />
                <x-form.input name="purchase_price" type="number" step="1" min="0" label="Harga (Rp)" :value="$device->purchase_price ? (int) $device->purchase_price : null" />
                <x-form.input name="warranty_until" type="date" label="Garansi sampai" :value="$device->warranty_until" />
                <x-form.textarea name="notes" label="Catatan" :value="$device->notes" class="sm:col-span-2 lg:col-span-3" />
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Foto & Lampiran</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label">Foto utama</label>
                    @if ($device->photo_path)
                        <img src="{{ route('devices.photo', $device) }}" class="mb-2 h-32 rounded-lg object-cover ring-1 ring-gray-200" alt="">
                        <x-form.checkbox name="remove_photo" label="Hapus foto" class="mb-2" />
                    @endif
                    <input type="file" name="photo" accept="image/*" data-max-kb="{{ min(5120, upload_limit_kb()) }}" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-royal-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-royal-700">
                    <p class="form-hint">JPG/PNG maks. {{ human_kb(min(5120, upload_limit_kb())) }} (foto besar otomatis diperkecil).</p>
                    @error('photo')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <x-form.attachments label="Lampiran tambahan (nota, manual, foto lain)" />
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ $device->exists ? route('devices.show', $device) : route('devices.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
