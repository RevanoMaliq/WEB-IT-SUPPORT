<x-app-layout :title="$device->asset_code">
    <x-page-header :title="$device->name" :subtitle="$device->asset_code.' · '.$device->category->name.' · '.$device->location->name" :back="route('devices.index')">
        <x-slot:actions>
            @if (! $device->trashed() && Gate::allows('manage'))
                <a href="{{ route('issues.create', ['device' => $device->id]) }}" class="btn btn-secondary"><x-icon name="bug" class="h-4 w-4" /> Catat Masalah</a>
                <a href="{{ route('maintenances.create', ['device' => $device->id]) }}" class="btn btn-secondary"><x-icon name="wrench" class="h-4 w-4" /> Maintenance</a>
                <a href="{{ route('devices.edit', $device) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('devices.destroy', $device)" />
            @endif
        </x-slot:actions>
    </x-page-header>
    @if ($device->trashed())
        <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">Perangkat ini sudah dihapus dan ada di Sampah. Data hanya bisa dilihat; pulihkan dulu untuk mengubahnya.</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Detail Perangkat</h2>
                    <div class="flex flex-wrap justify-end gap-x-4 gap-y-1"><x-badge :value="$device->condition" :label="$device->conditionLabel()" /><x-badge :value="$device->status" :label="$device->statusLabel()" /></div>
                </div>
                <div class="card-body grid gap-x-8 sm:grid-cols-2">
                    <dl class="divide-y divide-line">
                        <div class="dl-row"><dt>Kode aset</dt><dd class="font-mono">{{ $device->asset_code }}</dd></div>
                        <div class="dl-row"><dt>Merk / Model</dt><dd>{{ trim($device->brand.' '.$device->model) ?: '-' }}</dd></div>
                        <div class="dl-row"><dt>Serial number</dt><dd class="font-mono">{{ $device->serial_number ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Lokasi</dt><dd>{{ $device->location->name }}{{ $device->room ? ' — '.$device->room : '' }}</dd></div>
                        <div class="dl-row"><dt>Pengguna</dt><dd>{{ $device->assigned_to ?? '-' }}{{ $device->department ? ' ('.$device->department.')' : '' }}</dd></div>
                    </dl>
                    <dl class="divide-y divide-line">
                        <div class="dl-row"><dt>IP address</dt><dd class="font-mono">{{ $device->ip_address ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>MAC address</dt><dd class="font-mono">{{ $device->mac_address ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Pembelian</dt><dd>{{ tgl($device->purchase_date) }}{{ $device->purchase_price ? ' · '.rupiah($device->purchase_price) : '' }}</dd></div>
                        <div class="dl-row"><dt>Vendor</dt><dd>{{ $device->vendor ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Garansi</dt><dd>@if ($device->warranty_until){{ tgl($device->warranty_until) }} @if ($device->warranty_until->isPast())<span class="text-xs text-red-600">(habis)</span>@endif @else - @endif</dd></div>
                    </dl>
                    @if ($device->specifications)
                        <div class="mt-3 sm:col-span-2"><div class="mb-1 text-sm text-gray-500">Spesifikasi</div><div class="whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm">{{ $device->specifications }}</div></div>
                    @endif
                    @if ($device->notes)
                        <div class="mt-3 sm:col-span-2"><div class="mb-1 text-sm text-gray-500">Catatan</div><div class="whitespace-pre-line text-sm">{{ $device->notes }}</div></div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Riwayat Permasalahan</h2><span class="text-xs text-gray-500">{{ $issues->count() }}</span></div>
                @forelse ($issues as $i)
                    <a href="{{ route('issues.show', $i) }}" class="flex items-center gap-3 border-b border-line px-5 py-2.5 last:border-0 hover:bg-gray-50">
                        <span class="w-24 shrink-0 text-xs text-gray-500">{{ tgl($i->reported_at) }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm">{{ $i->title }}</span>
                        <x-badge :value="$i->status" :label="$i->statusLabel()" />
                    </a>
                @empty
                    <p class="px-5 py-4 text-sm text-gray-400">Belum ada permasalahan tercatat.</p>
                @endforelse
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Riwayat Maintenance</h2><span class="text-xs text-gray-500">{{ $maintenances->count() }}</span></div>
                @forelse ($maintenances as $m)
                    <a href="{{ route('maintenances.show', $m) }}" class="flex items-center gap-3 border-b border-line px-5 py-2.5 last:border-0 hover:bg-gray-50">
                        <span class="w-24 shrink-0 text-xs text-gray-500">{{ tgl($m->performed_date ?? $m->scheduled_date) }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm">{{ $m->title }}</span>
                        <x-badge :value="$m->status" :label="$m->statusLabel()" />
                    </a>
                @empty
                    <p class="px-5 py-4 text-sm text-gray-400">Belum ada maintenance tercatat.</p>
                @endforelse
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Lampiran</h2></div>
                <div class="card-body"><x-attachment-list :items="$device->attachments" /></div>
            </div>
        </div>

        <div class="space-y-6">
            @if (! $device->trashed() && Gate::allows('manage'))
                <div class="card" data-test="qr-card">
                    <div class="card-header"><h2 class="card-title">QR Lapor Kendala</h2></div>
                    <div class="card-body flex items-center gap-4">
                        <div class="h-28 w-28 shrink-0 rounded-lg bg-white p-1 ring-1 ring-gray-200">{!! \App\Services\QrCode::svg($device->reportUrl(), 200) !!}</div>
                        <div class="min-w-0 space-y-2 text-sm">
                            <p class="text-gray-600">Tempel di perangkat. Karyawan scan dengan HP → form lapor terbuka dengan perangkat ini sudah terisi.</p>
                            <a href="{{ route('devices.labels', ['ids' => [$device->id]]) }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="qr" class="h-4 w-4" /> Cetak Label</a>
                            <a href="{{ $device->reportUrl() }}" target="_blank" class="block truncate font-mono text-xs text-royal-600 hover:underline">{{ $device->reportUrl() }}</a>
                        </div>
                    </div>
                </div>
            @endif
            <div class="card overflow-hidden">
                @if ($device->photo_path)
                    <a href="{{ route('devices.photo', $device) }}" target="_blank"><img src="{{ route('devices.photo', $device) }}" alt="Foto {{ $device->name }}" class="h-56 w-full object-cover"></a>
                @else
                    <div class="flex h-40 items-center justify-center bg-gray-50 text-gray-300"><x-icon name="cpu" class="h-12 w-12" /></div>
                @endif
            </div>

            @if ($device->ipAddresses->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">IP Terdaftar</h2></div>
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($device->ipAddresses as $ip)
                            <li class="px-5 py-2"><span class="font-mono">{{ $ip->ip_address }}</span> <span class="text-xs text-gray-500">{{ $ip->typeLabel() }} {{ $ip->vlan ? '· VLAN '.$ip->vlan : '' }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card" id="riwayat">
                <div class="card-header"><h2 class="card-title">Riwayat Perangkat</h2></div>
                @can('manage')
                    <form method="POST" action="{{ route('devices.history.store', $device) }}" class="space-y-2 border-b border-line p-4" x-data="{ open: false }">
                        @csrf
                        <button type="button" class="btn btn-secondary btn-sm w-full" @click="open = !open" x-show="!open"><x-icon name="plus" class="h-4 w-4" /> Tambah riwayat</button>
                        <div x-show="open" x-cloak class="space-y-2">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="date" name="date" value="{{ today()->toDateString() }}" class="form-input" required>
                                <select name="type" class="form-input">@foreach (config('smileit.device_history_types') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                            </div>
                            <textarea name="description" rows="2" class="form-input" placeholder="cth. Ganti SSD 512GB, upgrade RAM 16GB" required></textarea>
                            <button class="btn btn-primary btn-sm w-full">Simpan</button>
                        </div>
                    </form>
                @endcan
                <ol class="relative space-y-4 p-5">
                    @forelse ($device->histories as $h)
                        <li class="relative border-l-2 border-royal-100 pl-4">
                            <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-royal-500"></span>
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs text-gray-500">{{ tgl($h->date) }} · {{ $h->typeLabel() }}</div>
                                @can('manage')
                                    <form method="POST" action="{{ route('devices.history.destroy', [$device, $h]) }}" data-confirm="Hapus riwayat ini?">@csrf @method('DELETE')<button class="text-gray-300 hover:text-red-500" title="Hapus"><x-icon name="x" class="h-3.5 w-3.5" /></button></form>
                                @endcan
                            </div>
                            <div class="text-sm text-gray-800">{{ $h->description }}</div>
                            @if ($h->user)<div class="text-xs text-gray-400">oleh {{ $h->user->name }}</div>@endif
                        </li>
                    @empty
                        <li class="text-sm text-gray-400">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </div>
            <x-meta :model="$device" />
        </div>
    </div>
</x-app-layout>
